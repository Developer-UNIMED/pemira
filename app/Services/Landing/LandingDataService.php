<?php

namespace App\Services\Landing;

use App\Models\ElectionSchedule;
use App\Services\Faculty\FacultyService;
use App\Services\Modules\SemaService;
use App\Services\Modules\SemafService;
use App\Services\Schedule\ElectionScheduleService;
use Illuminate\Support\Facades\Cache;

class LandingDataService
{
    public const CACHE_KEY = 'pemira:landing_summary';

    public const CACHE_TTL_SECONDS = 60;

    public function __construct(
        private readonly ElectionScheduleService $scheduleService,
        private readonly SemaService $semaService,
        private readonly SemafService $semafService,
        private readonly FacultyService $facultyService,
    ) {}

    /**
     * @return array{
     *     scheduleState: array{schedule: ?ElectionSchedule, status: string, is_open: bool, message: string},
     *     semaCount: int,
     *     semafCount: int,
     *     facultyCount: int
     * }
     */
    public function getData(): array
    {
        /** @var array{schedule: ?array<string, mixed>, semaCount: int, semafCount: int, facultyCount: int} $cached */
        $cached = Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function (): array {
            $schedule = $this->scheduleService->getActiveSchedule();
            $scheduleId = $schedule?->id;

            return [
                'schedule' => $schedule?->getAttributes(),
                'semaCount' => $this->semaService->count($scheduleId),
                'semafCount' => $this->semafService->count($scheduleId),
                'facultyCount' => $this->facultyService->listAll()->count(),
            ];
        });

        $schedule = is_array($cached['schedule'])
            ? (new ElectionSchedule)->newFromBuilder($cached['schedule'])
            : null;

        // Compute open/upcoming/closed state dynamically from current clock (0 SQL queries, exact to the second)
        return [
            'scheduleState' => $this->scheduleService->buildScheduleState($schedule),
            'semaCount' => $cached['semaCount'],
            'semafCount' => $cached['semafCount'],
            'facultyCount' => $cached['facultyCount'],
        ];
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
