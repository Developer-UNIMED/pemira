<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\VotingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSemaRequest;
use App\Http\Requests\Admin\UpdateSemaRequest;
use App\Services\Faculty\FacultyService;
use App\Services\Modules\SemaService;
use App\Services\Schedule\ElectionScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SemaController extends Controller
{
    public function __construct(
        private readonly SemaService $semaService,
        private readonly ElectionScheduleService $scheduleService,
        private readonly FacultyService $facultyService,
    ) {}

    public function index(Request $request): View
    {
        $schedules = $this->scheduleService->listAll();
        $faculties = $this->facultyService->listAll();

        $selectedScheduleId = $request->filled('schedule_id')
            ? $request->integer('schedule_id')
            : $this->scheduleService->getDisplaySchedule()?->id;

        $selectedFacultyId = $request->filled('faculty_id')
            ? $request->integer('faculty_id')
            : null;

        return view('admin.sema.index', [
            'candidates' => $this->semaService->listWithFacultyFilter($selectedScheduleId, $selectedFacultyId, $faculties),
            'schedules' => $schedules,
            'faculties' => $faculties,
            'selectedScheduleId' => $selectedScheduleId,
            'selectedFacultyId' => $selectedFacultyId,
        ]);
    }

    public function create(): View
    {
        return view('admin.sema.create', [
            'schedules' => $this->scheduleService->listAll(),
            'defaultScheduleId' => $this->scheduleService->getDisplaySchedule()?->id,
        ]);
    }

    public function store(StoreSemaRequest $request): RedirectResponse
    {
        $this->semaService->create(
            $request->validated(),
            $request->file('photo')
        );

        return redirect()
            ->route('admin.sema.index')
            ->with('success', 'Calon SEMA berhasil ditambahkan.');
    }

    public function edit(int $sema): View
    {
        return view('admin.sema.edit', [
            'candidate' => $this->semaService->findOrFail($sema),
            'schedules' => $this->scheduleService->listAll(),
        ]);
    }

    public function update(UpdateSemaRequest $request, int $sema): RedirectResponse
    {
        $this->semaService->update(
            $sema,
            $request->validated(),
            $request->file('photo')
        );

        return redirect()
            ->route('admin.sema.index')
            ->with('success', 'Data calon SEMA berhasil diperbarui.');
    }

    public function destroy(int $sema): RedirectResponse
    {
        try {
            $this->semaService->delete($sema);

            return redirect()
                ->route('admin.sema.index')
                ->with('success', 'Calon SEMA berhasil dihapus.');
        } catch (VotingException $e) {
            return redirect()
                ->route('admin.sema.index')
                ->with('error', $e->getMessage());
        }
    }
}
