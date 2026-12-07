<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\VotingException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportCandidatesRequest;
use App\Services\Faculty\FacultyService;
use App\Services\Modules\CandidateImportService;
use App\Services\Schedule\ElectionScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

class CandidateImportController extends Controller
{
    public function __construct(
        private readonly CandidateImportService $importService,
        private readonly ElectionScheduleService $scheduleService,
        private readonly FacultyService $facultyService,
    ) {}

    public function index(): View
    {
        return view('admin.import.index', [
            'schedules' => $this->scheduleService->listAll(),
            'defaultScheduleId' => $this->scheduleService->getDisplaySchedule()?->id,
            'faculties' => $this->facultyService->listAll(),
        ]);
    }

    public function store(ImportCandidatesRequest $request): RedirectResponse
    {
        try {
            $summary = $this->importService->import(
                $request->file('file'),
                $request->integer('election_schedule_id'),
            );

            $message = sprintf(
                'Import selesai! %d calon baru ditambahkan (%d SEMA, %d SEMAF), %d duplikat diperbarui, %d dilewati.',
                $summary['created'],
                $summary['sema'],
                $summary['semaf'],
                $summary['updated'],
                $summary['skipped'],
            );

            return redirect()
                ->route('admin.candidates.import.index')
                ->with('success', $message)
                ->with('import_summary', $summary);
        } catch (VotingException $e) {
            return redirect()
                ->route('admin.candidates.import.index')
                ->with('error', $e->getMessage());
        } catch (Throwable) {
            return redirect()
                ->route('admin.candidates.import.index')
                ->with('error', 'Gagal membaca file Excel. Pastikan format file .xlsx/.xls valid.');
        }
    }
}
