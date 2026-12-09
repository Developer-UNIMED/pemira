<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateStudentLoginAccessRequest;
use App\Services\Auth\StudentLoginAccessService;
use App\Services\Schedule\ElectionScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StudentLoginAccessController extends Controller
{
    public function __construct(
        private readonly StudentLoginAccessService $studentLoginAccess,
        private readonly ElectionScheduleService $scheduleService,
    ) {}

    public function edit(): View
    {
        abort_unless((bool) config('pemira.student_login_menu_enabled', false), 404);

        $scheduleState = $this->scheduleService->getScheduleState();
        $settings = $this->studentLoginAccess->getSettings();
        $loginState = $this->studentLoginAccess->resolveState($scheduleState);

        return view('admin.student-login.edit', [
            'scheduleState' => $scheduleState,
            'settings' => $settings,
            'loginState' => $loginState,
        ]);
    }

    public function update(UpdateStudentLoginAccessRequest $request): RedirectResponse
    {
        abort_unless((bool) config('pemira.student_login_menu_enabled', false), 404);

        $payload = [
            'mode' => (string) $request->validated('mode'),
            'closed_message' => $request->validated('closed_message'),
        ];

        if ($request->has('allow_upcoming')) {
            $payload['allow_upcoming'] = $request->boolean('allow_upcoming');
        }

        $this->studentLoginAccess->updateSettings($payload);

        return redirect()
            ->route('admin.student-login.edit')
            ->with('success', 'Pengaturan akses login mahasiswa berhasil diperbarui.');
    }
}
