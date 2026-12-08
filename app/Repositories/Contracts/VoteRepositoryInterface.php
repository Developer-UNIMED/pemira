<?php

namespace App\Repositories\Contracts;

use App\Enums\CandidateModule;
use App\Models\Vote;

interface VoteRepositoryInterface
{
    public function hasVoted(int $scheduleId, int $userId, CandidateModule $module): bool;

    /**
     * @return array<string, bool>
     */
    public function getVotedModulesMap(int $scheduleId, int $userId): array;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Vote;

    public function countByScheduleAndModule(int $scheduleId, CandidateModule $module): int;

    public function countDistinctVoters(int $scheduleId): int;

    public function hasVotesForCandidate(int $candidateId): bool;

    public function deleteBySchedule(int $scheduleId, ?CandidateModule $module = null): int;
}
