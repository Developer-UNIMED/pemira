<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\VotingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ScheduleRequest;
use App\Services\Schedule\ElectionScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function __construct(
        private readonly ElectionScheduleService $scheduleService,
    ) {}

    public function index(): View
    {
        $this->ensureScheduleMenuEnabled();

        return view('admin.schedules.index', [
            'schedules' => $this->scheduleService->listAll(),
        ]);
    }

    public function create(): View
    {
        $this->ensureScheduleMenuEnabled();

        return view('admin.schedules.create');
    }

    public function store(ScheduleRequest $request): RedirectResponse
    {
        $this->ensureScheduleMenuEnabled();

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $this->scheduleService->create($data);

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal pemilihan berhasil ditambahkan.');
    }

    public function edit(int $schedule): View
    {
        $this->ensureScheduleMenuEnabled();

        return view('admin.schedules.edit', [
            'schedule' => $this->scheduleService->findOrFail($schedule),
        ]);
    }

    public function update(ScheduleRequest $request, int $schedule): RedirectResponse
    {
        $this->ensureScheduleMenuEnabled();

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $this->scheduleService->update($schedule, $data);

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal pemilihan berhasil diperbarui.');
    }

    public function activate(int $schedule): RedirectResponse
    {
        $this->ensureScheduleMenuEnabled();

        $this->scheduleService->activate($schedule);

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Jadwal pemilihan berhasil diaktifkan.');
    }

    public function destroy(int $schedule): RedirectResponse
    {
        $this->ensureScheduleMenuEnabled();

        try {
            $this->scheduleService->delete($schedule);

            return redirect()
                ->route('admin.schedules.index')
                ->with('success', 'Jadwal pemilihan berhasil dihapus.');
        } catch (VotingException $e) {
            return redirect()
                ->route('admin.schedules.index')
                ->with('error', $e->getMessage());
        }
    }

    private function ensureScheduleMenuEnabled(): void
    {
        abort_unless((bool) config('pemira.schedule_menu_enabled', false), 404);
    }
}
