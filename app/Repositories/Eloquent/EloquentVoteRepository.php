<?php

namespace App\Repositories\Eloquent;

use App\Enums\CandidateModule;
use App\Models\Vote;
use App\Repositories\Contracts\VoteRepositoryInterface;

class EloquentVoteRepository implements VoteRepositoryInterface
{
    public function hasVoted(int $scheduleId, int $userId, CandidateModule $module): bool
    {
        return Vote::query()
            ->where('election_schedule_id', $scheduleId)
            ->where('user_id', $userId)
            ->where('module_type', $module->value)
            ->exists();
    }

    public function getVotedModulesMap(int $scheduleId, int $userId): array
    {
        $votedModules = Vote::query()
            ->where('election_schedule_id', $scheduleId)
            ->where('user_id', $userId)
            ->pluck('module_type')
            ->map(fn ($module) => $module instanceof CandidateModule ? $module->value : (string) $module)
            ->all();

        $map = [];
        foreach (CandidateModule::cases() as $module) {
            $map[$module->value] = in_array($module->value, $votedModules, true);
        }

        return $map;
    }

    public function create(array $data): Vote
    {
        return Vote::query()->create($data);
    }

    public function countByScheduleAndModule(int $scheduleId, CandidateModule $module): int
    {
        return Vote::query()
            ->where('election_schedule_id', $scheduleId)
            ->where('module_type', $module->value)
            ->count();
    }

    public function countDistinctVoters(int $scheduleId): int
    {
        return Vote::query()
            ->where('election_schedule_id', $scheduleId)
            ->distinct('user_id')
            ->count('user_id');
    }

    public function hasVotesForCandidate(int $candidateId): bool
    {
        return Vote::query()
            ->where('candidate_id', $candidateId)
            ->exists();
    }

    public function deleteBySchedule(int $scheduleId, ?CandidateModule $module = null): int
    {
        return Vote::query()
            ->where('election_schedule_id', $scheduleId)
            ->when($module !== null, fn ($q) => $q->where('module_type', $module->value))
            ->delete();
    }
}
