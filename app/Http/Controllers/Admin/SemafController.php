<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\VotingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSemafRequest;
use App\Http\Requests\Admin\UpdateSemafRequest;
use App\Services\Faculty\FacultyService;
use App\Services\Modules\SemafService;
use App\Services\Schedule\ElectionScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SemafController extends Controller
{
    public function __construct(
        private readonly SemafService $semafService,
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

        return view('admin.semaf.index', [
            'candidates' => $this->semafService->list($selectedScheduleId, $selectedFacultyId),
            'schedules' => $schedules,
            'faculties' => $faculties,
            'selectedScheduleId' => $selectedScheduleId,
            'selectedFacultyId' => $selectedFacultyId,
        ]);
    }

    public function create(): View
    {
        return view('admin.semaf.create', [
            'schedules' => $this->scheduleService->listAll(),
            'faculties' => $this->facultyService->listAll(),
            'defaultScheduleId' => $this->scheduleService->getDisplaySchedule()?->id,
        ]);
    }

    public function store(StoreSemafRequest $request): RedirectResponse
    {
        $this->semafService->create(
            $request->validated(),
            $request->file('photo')
        );

        return redirect()
            ->route('admin.semaf.index')
            ->with('success', 'Calon SEMAF berhasil ditambahkan.');
    }

    public function edit(int $semaf): View
    {
        return view('admin.semaf.edit', [
            'candidate' => $this->semafService->findOrFail($semaf),
            'schedules' => $this->scheduleService->listAll(),
            'faculties' => $this->facultyService->listAll(),
        ]);
    }

    public function update(UpdateSemafRequest $request, int $semaf): RedirectResponse
    {
        $this->semafService->update(
            $semaf,
            $request->validated(),
            $request->file('photo')
        );

        return redirect()
            ->route('admin.semaf.index')
            ->with('success', 'Data calon SEMAF berhasil diperbarui.');
    }

    public function destroy(int $semaf): RedirectResponse
    {
        try {
            $this->semafService->delete($semaf);

            return redirect()
                ->route('admin.semaf.index')
                ->with('success', 'Calon SEMAF berhasil dihapus.');
        } catch (VotingException $e) {
            return redirect()
                ->route('admin.semaf.index')
                ->with('error', $e->getMessage());
        }
    }
}
