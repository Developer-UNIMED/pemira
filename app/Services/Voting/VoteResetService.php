<?php

namespace App\Services\Voting;

use App\Enums\CandidateModule;
use App\Exceptions\VotingException;
use App\Models\ElectionSchedule;
use App\Models\User;
use App\Repositories\Contracts\VoteRepositoryInterface;
use App\Services\Schedule\ElectionScheduleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class VoteResetService
{
    public const SCOPE_ALL = 'all';

    public const SCOPE_SEMA = 'sema';

    public const SCOPE_SEMAF = 'semaf';

    public function __construct(
        private readonly ElectionScheduleService $scheduleService,
        private readonly VoteRepositoryInterface $votes,
    ) {}

    /**
     * @return list<array{
     *     schedule: ElectionSchedule,
     *     semaVotes: int,
     *     semafVotes: int,
     *     totalVotes: int,
     *     distinctVoters: int
     * }>
     */
    public function getSchedulesWithStats(): array
    {
        $schedules = $this->scheduleService->listAll();
        $rows = [];

        foreach ($schedules as $schedule) {
            $semaVotes = $this->votes->countByScheduleAndModule($schedule->id, CandidateModule::SEMA);
            $semafVotes = $this->votes->countByScheduleAndModule($schedule->id, CandidateModule::SEMAF);

            $rows[] = [
                'schedule' => $schedule,
                'semaVotes' => $semaVotes,
                'semafVotes' => $semafVotes,
                'totalVotes' => $semaVotes + $semafVotes,
                'distinctVoters' => $this->votes->countDistinctVoters($schedule->id),
            ];
        }

        return $rows;
    }

    /**
     * @return array{schedule: ElectionSchedule, scope: string, scopeLabel: string, deletedCount: int}
     */
    public function resetVotes(User $admin, int $scheduleId, string $scope = self::SCOPE_ALL): array
    {
        if (! $admin->isAdmin()) {
            throw new VotingException('Hanya Admin yang diizinkan melakukan reset suara voting.');
        }

        $schedule = $this->scheduleService->findOrFail($scheduleId);

        $module = match ($scope) {
            self::SCOPE_ALL => null,
            self::SCOPE_SEMA => CandidateModule::SEMA,
            self::SCOPE_SEMAF => CandidateModule::SEMAF,
            default => throw new VotingException('Cakupan reset suara tidak valid.'),
        };

        $deletedCount = DB::transaction(
            fn (): int => $this->votes->deleteBySchedule($schedule->id, $module)
        );

        Log::warning('Admin mereset suara voting.', [
            'admin_id' => $admin->id,
            'admin_email' => $admin->email,
            'schedule_id' => $schedule->id,
            'schedule_title' => $schedule->title,
            'scope' => $scope,
            'deleted_votes' => $deletedCount,
        ]);

        return [
            'schedule' => $schedule,
            'scope' => $scope,
            'scopeLabel' => self::scopeLabel($scope),
            'deletedCount' => $deletedCount,
        ];
    }

    public static function scopeLabel(string $scope): string
    {
        return match ($scope) {
            self::SCOPE_SEMA => 'SEMA saja',
            self::SCOPE_SEMAF => 'SEMAF saja',
            default => 'Semua (SEMA & SEMAF)',
        };
    }
}
