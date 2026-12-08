<?php

namespace App\Repositories\Contracts;

use App\Models\Candidate;
use Illuminate\Database\Eloquent\Collection;

interface CandidateRepositoryInterface
{
    /**
     * @return Collection<int, Candidate>
     */
    public function getByModule(?int $scheduleId = null, ?int $facultyId = null, ?string $nimPrefix = null): Collection;

    public function findByIdAndModule(int $id): ?Candidate;

    public function findByScheduleAndNim(int $scheduleId, string $nim): ?Candidate;

    public function existsNim(
        int $scheduleId,
        string $nim,
        ?int $ignoreCandidateId = null
    ): bool;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Candidate;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Candidate $candidate, array $data): Candidate;

    public function delete(Candidate $candidate): bool;

    public function countBySchedule(?int $scheduleId = null, ?int $facultyId = null, ?string $nimPrefix = null): int;

    /**
     * @return Collection<int, Candidate>
     */
    public function getWithVoteCounts(int $scheduleId, ?int $facultyId = null, ?string $nimPrefix = null): Collection;
}
