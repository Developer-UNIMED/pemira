<?php

namespace Tests\Feature;

use App\Models\ElectionSchedule;
use App\Models\User;
use App\Services\Auth\StudentLoginAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminStudentLoginAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_student_login_buttons_and_routes_are_disabled_when_no_schedule_exists(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Login Mahasiswa Ditutup')
            ->assertDontSee(route('auth.keycloak.redirect'), false);

        $this->get(route('login'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');

        $this->get(route('auth.keycloak.redirect'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');

        $this->get(route('auth.keycloak.callback'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');

        // Admin login portal remains accessible
        $this->get(route('administrator.login'))->assertOk();
    }

    public function test_student_login_buttons_and_routes_are_disabled_when_schedule_is_closed(): void
    {
        ElectionSchedule::query()->create([
            'title' => 'PEMIRA UNIMED 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        Carbon::setTestNow('2026-12-03 17:00:01');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Login Mahasiswa Ditutup')
            ->assertDontSee(route('auth.keycloak.redirect'), false);

        $this->get(route('login'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', 'Akses login mahasiswa dinonaktifkan karena jadwal voting telah selesai.');

        $this->get(route('auth.keycloak.redirect'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');

        $this->get(route('auth.keycloak.callback'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');
    }

    public function test_student_login_is_enabled_when_active_schedule_is_upcoming_or_open(): void
    {
        ElectionSchedule::query()->create([
            'title' => 'PEMIRA UNIMED 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        // Upcoming: enabled by default so students can view candidates
        Carbon::setTestNow('2026-12-03 08:00:00');
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('auth.keycloak.redirect'), false)
            ->assertDontSee('Login Mahasiswa Ditutup');
        $this->get(route('login'))->assertOk();

        // Open: enabled
        Carbon::setTestNow('2026-12-03 10:00:00');
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('auth.keycloak.redirect'), false)
            ->assertDontSee('Login Mahasiswa Ditutup');
        $this->get(route('login'))->assertOk();
    }

    public function test_student_login_settings_menu_is_hidden_and_returns_404_by_default(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Akses Login Mahasiswa');

        $this->actingAs($admin)
            ->get(route('admin.student-login.edit'))
            ->assertNotFound();

        $this->actingAs($admin)
            ->put(route('admin.student-login.update'), [
                'mode' => StudentLoginAccessService::MODE_FORCE_OPEN,
            ])
            ->assertNotFound();
    }

    public function test_admin_can_control_student_login_access_modes_and_upcoming_option(): void
    {
        config(['pemira.student_login_menu_enabled' => true]);

        $admin = User::factory()->admin()->create();

        ElectionSchedule::query()->create([
            'title' => 'PEMIRA UNIMED 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        Carbon::setTestNow('2026-12-03 10:00:00');

        // Admin views new settings menu
        $this->actingAs($admin)
            ->get(route('admin.student-login.edit'))
            ->assertOk()
            ->assertSee('Akses Login Mahasiswa')
            ->assertSee('AKTIF (Dapat Login)');

        // 1. Force closed overrides open schedule + custom message
        $this->actingAs($admin)
            ->put(route('admin.student-login.update'), [
                'mode' => StudentLoginAccessService::MODE_FORCE_CLOSED,
                'closed_message' => 'Portal sedang maintenance oleh panitia.',
            ])
            ->assertRedirect(route('admin.student-login.edit'))
            ->assertSessionHas('success');

        auth()->logout();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Login Mahasiswa Ditutup')
            ->assertSee('Portal sedang maintenance oleh panitia.')
            ->assertDontSee(route('auth.keycloak.redirect'), false);

        $this->get(route('login'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error', 'Portal sedang maintenance oleh panitia.');

        // 2. Force open allows login even when schedule is closed
        Carbon::setTestNow('2026-12-03 19:00:00');
        $this->actingAs($admin)
            ->put(route('admin.student-login.update'), [
                'mode' => StudentLoginAccessService::MODE_FORCE_OPEN,
                'closed_message' => '',
            ])
            ->assertRedirect(route('admin.student-login.edit'));

        auth()->logout();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('auth.keycloak.redirect'), false)
            ->assertDontSee('Login Mahasiswa Ditutup');
        $this->get(route('login'))->assertOk();

        // 3. Auto mode with allow_upcoming = false blocks login during upcoming
        Carbon::setTestNow('2026-12-03 08:00:00');
        $this->actingAs($admin)
            ->put(route('admin.student-login.update'), [
                'mode' => StudentLoginAccessService::MODE_AUTO,
                'allow_upcoming' => '0',
                'closed_message' => '',
            ])
            ->assertRedirect(route('admin.student-login.edit'));

        auth()->logout();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Login Mahasiswa Ditutup');
        $this->get(route('login'))
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');
    }

    public function test_mahasiswa_cannot_access_admin_student_login_settings(): void
    {
        config(['pemira.student_login_menu_enabled' => true]);

        $mahasiswa = User::factory()->mahasiswa()->create();

        $this->actingAs($mahasiswa)
            ->get(route('admin.student-login.edit'))
            ->assertForbidden();

        $this->actingAs($mahasiswa)
            ->put(route('admin.student-login.update'), [
                'mode' => StudentLoginAccessService::MODE_FORCE_OPEN,
            ])
            ->assertForbidden();
    }
}
