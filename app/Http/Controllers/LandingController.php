<?php

namespace App\Http\Controllers;

use App\Services\Faculty\FacultyService;
use App\Services\Modules\SemaService;
use App\Services\Modules\SemafService;
use App\Services\Schedule\ElectionScheduleService;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __construct(
        private readonly ElectionScheduleService $scheduleService,
        private readonly SemaService $semaService,
        private readonly SemafService $semafService,
        private readonly FacultyService $facultyService,
    ) {}

    public function index(): View
    {
        $scheduleState = $this->scheduleService->getScheduleState();
        $scheduleId = $scheduleState['schedule']?->id;

        return view('landing', [
            'scheduleState' => $scheduleState,
            'semaCount' => $this->semaService->count($scheduleId),
            'semafCount' => $this->semafService->count($scheduleId),
            'facultyCount' => $this->facultyService->listAll()->count(),
        ]);
    }
}
