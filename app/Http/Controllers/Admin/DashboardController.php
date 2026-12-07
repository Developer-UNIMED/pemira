<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Faculty\FacultyService;
use App\Services\Modules\SemaService;
use App\Services\Modules\SemafService;
use App\Services\Schedule\ElectionScheduleService;
use App\Services\Voting\VotingResultService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly SemaService $semaService,
        private readonly SemafService $semafService,
        private readonly FacultyService $facultyService,
        private readonly ElectionScheduleService $scheduleService,
        private readonly VotingResultService $resultService,
    ) {}

    public function index(): View
    {
        $scheduleState = $this->scheduleService->getScheduleState();
        $activeScheduleId = $scheduleState['schedule']?->id;
        $results = $this->resultService->getResults($activeScheduleId);
        $ongoingResults = $this->resultService->getOngoingDashboardResults(5);

        return view('admin.dashboard', [
            'scheduleState' => $scheduleState,
            'semaCount' => $this->semaService->count($activeScheduleId),
            'semafCount' => $this->semafService->count($activeScheduleId),
            'facultyCount' => $this->facultyService->listAll()->count(),
            'summary' => $results['summary'],
            'ongoingResults' => $ongoingResults,
        ]);
    }
}
