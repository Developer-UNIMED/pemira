<?php

namespace App\Services\Landing;

use App\Models\ElectionSchedule;
use App\Services\Auth\StudentLoginAccessService;
use App\Services\Faculty\FacultyService;
use App\Services\Modules\SemaService;
use App\Services\Modules\SemafService;
use App\Services\Schedule\ElectionScheduleService;
use Illuminate\Support\Facades\Cache;

class LandingDataService
{
    public const CACHE_KEY = 'pemira:landing_summary:v2';

    public const CACHE_TTL_SECONDS = 60;

    public function __construct(
        private readonly ElectionScheduleService $scheduleService,
        private readonly SemaService $semaService,
        private readonly SemafService $semafService,
        private readonly FacultyService $facultyService,
        private readonly StudentLoginAccessService $studentLoginAccess,
    ) {}

    /**
     * @return array{
     *     scheduleState: array{schedule: ?ElectionSchedule, status: string, is_open: bool, message: string},
     *     studentLoginState: array{is_enabled: bool, mode: string, allow_upcoming: bool, reason: string},
     *     semaCount: int,
     *     semafCount: int,
     *     facultyCount: int
     * }
     */
    public function getData(): array
    {
        /** @var array{schedule: ?array{id: int, title: string, start_at: string, end_at: string, is_active: bool}, semaCount: int, semafCount: int, facultyCount: int} $cached */
        $cached = Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function (): array {
            $schedule = $this->scheduleService->getActiveSchedule();
            $scheduleId = $schedule?->id;

            return [
                'schedule' => $schedule ? [
                    'id' => (int) $schedule->id,
                    'title' => (string) $schedule->title,
                    'start_at' => $schedule->start_at->toIso8601String(),
                    'end_at' => $schedule->end_at->toIso8601String(),
                    'is_active' => (bool) $schedule->is_active,
                ] : null,
                'semaCount' => $this->semaService->count($scheduleId),
                'semafCount' => $this->semafService->count($scheduleId),
                'facultyCount' => $this->facultyService->listAll()->count(),
            ];
        });

        $schedule = $this->hydrateSchedule($cached['schedule'] ?? null);
        $scheduleState = $this->scheduleService->buildScheduleState($schedule);

        // Compute open/upcoming/closed state dynamically from current clock (0 SQL queries, exact to the second)
        return [
            'scheduleState' => $scheduleState,
            'studentLoginState' => $this->studentLoginAccess->resolveState($scheduleState),
            'semaCount' => (int) ($cached['semaCount'] ?? 0),
            'semafCount' => (int) ($cached['semafCount'] ?? 0),
            'facultyCount' => (int) ($cached['facultyCount'] ?? 0),
        ];
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @param  ?array{id: int, title: string, start_at: string, end_at: string, is_active: bool}  $data
     */
    private function hydrateSchedule(?array $data): ?ElectionSchedule
    {
        if (! is_array($data)) {
            return null;
        }

        $schedule = new ElectionSchedule([
            'title' => $data['title'],
            'start_at' => $data['start_at'],
            'end_at' => $data['end_at'],
            'is_active' => $data['is_active'],
        ]);
        $schedule->id = (int) $data['id'];
        $schedule->exists = true;

        return $schedule;
    }
}
