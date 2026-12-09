<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\CandidateImportController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FacultyController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\SemaController;
use App\Http\Controllers\Admin\SemafController;
use App\Http\Controllers\Admin\StudentLoginAccessController;
use App\Http\Controllers\Admin\VoteResetController;
use App\Http\Controllers\Admin\VotingReportController;
use App\Http\Controllers\Auth\KeycloakAuthController;
use App\Http\Controllers\Auth\StaffLoginController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Mahasiswa\DashboardController as MahasiswaDashboardController;
use App\Http\Controllers\Mahasiswa\SemaVoteController;
use App\Http\Controllers\Mahasiswa\SemafVoteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('home');

Route::middleware('guest')->group(function (): void {
    // Public Student SSO Login Portal (disabled automatically when no active/upcoming schedule or closed)
    Route::middleware('student.login.enabled')->group(function (): void {
        Route::get('/login', [StaffLoginController::class, 'showStudentLoginForm'])->name('login');
        Route::get('/auth/keycloak/redirect', [KeycloakAuthController::class, 'redirect'])->name('auth.keycloak.redirect');
        Route::get('/auth/keycloak/callback', [KeycloakAuthController::class, 'callback'])->name('auth.keycloak.callback');
    });

    // Dedicated Administrator Login Portal (always accessible)
    Route::get('/administrator', [StaffLoginController::class, 'showAdministratorLoginForm'])->name('administrator.login');
    Route::post('/administrator', [StaffLoginController::class, 'authenticate'])->name('administrator.authenticate');
});

Route::post('/logout', [StaffLoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function (): void {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('sema', SemaController::class)->except(['show']);
        Route::resource('semaf', SemafController::class)->except(['show']);

        Route::get('/import-candidates', [CandidateImportController::class, 'index'])->name('candidates.import.index');
        Route::post('/import-candidates', [CandidateImportController::class, 'store'])->name('candidates.import.store');

        Route::prefix('hasil-voting')->name('voting.')->group(function (): void {
            Route::get('/sema', [VotingReportController::class, 'sema'])->name('sema');
            Route::get('/semaf', [VotingReportController::class, 'semaf'])->name('semaf');
            Route::get('/export', [VotingReportController::class, 'exportExcel'])->name('export');
        });

        Route::resource('schedules', ScheduleController::class)->except(['show']);
        Route::patch('schedules/{schedule}/activate', [ScheduleController::class, 'activate'])
            ->name('schedules.activate');

        Route::get('/reset-voting', [VoteResetController::class, 'index'])->name('vote-reset.index');
        Route::delete('/reset-voting', [VoteResetController::class, 'destroy'])->name('vote-reset.destroy');

        Route::get('/akses-login', [StudentLoginAccessController::class, 'edit'])->name('student-login.edit');
        Route::put('/akses-login', [StudentLoginAccessController::class, 'update'])->name('student-login.update');

        Route::resource('faculties', FacultyController::class)->except(['show']);

        Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
        Route::put('/account', [AccountController::class, 'update'])->name('account.update');
    });

Route::prefix('mahasiswa')
    ->name('mahasiswa.')
    ->middleware(['auth', 'role:mahasiswa'])
    ->group(function (): void {
        Route::get('/dashboard', [MahasiswaDashboardController::class, 'index'])->name('dashboard');

        Route::get('/sema', [SemaVoteController::class, 'index'])->name('sema.index');
        Route::post('/sema', [SemaVoteController::class, 'store'])
            ->middleware('voting.open')
            ->name('sema.store');

        Route::get('/semaf', [SemafVoteController::class, 'index'])->name('semaf.index');
        Route::post('/semaf', [SemafVoteController::class, 'store'])
            ->middleware('voting.open')
            ->name('semaf.store');
    });
