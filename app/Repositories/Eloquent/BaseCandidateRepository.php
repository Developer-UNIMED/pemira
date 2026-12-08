<?php

namespace App\Repositories\Eloquent;

use App\Enums\CandidateModule;
use App\Models\Candidate;
use App\Repositories\Contracts\CandidateRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

abstract class BaseCandidateRepository implements CandidateRepositoryInterface
{
    abstract protected function module(): CandidateModule;

    public function getByModule(?int $scheduleId = null, ?int $facultyId = null, ?string $nimPrefix = null): Collection
    {
        $prefix = $nimPrefix !== null ? trim($nimPrefix) : '';

        return Candidate::query()
            ->with(['faculty', 'schedule'])
            ->withCount('votes')
            ->where('module_type', $this->module()->value)
            ->when($scheduleId !== null, fn ($q) => $q->where('election_schedule_id', $scheduleId))
            ->when($facultyId !== null, fn ($q) => $q->where('faculty_id', $facultyId))
            ->when($prefix !== '', fn ($q) => $q->where('nim', 'like', addcslashes($prefix, '\\%_').'%'))
            ->orderBy('faculty_id')
            ->orderBy('name')
            ->get();
    }

    public function findByIdAndModule(int $id): ?Candidate
    {
        return Candidate::query()
            ->with(['faculty', 'schedule'])
            ->where('module_type', $this->module()->value)
            ->find($id);
    }

    public function findByScheduleAndNim(int $scheduleId, string $nim): ?Candidate
    {
        return Candidate::query()
            ->where('module_type', $this->module()->value)
            ->where('election_schedule_id', $scheduleId)
            ->where('nim', $nim)
            ->first();
    }

    public function existsNim(
        int $scheduleId,
        string $nim,
        ?int $ignoreCandidateId = null
    ): bool {
        return Candidate::query()
            ->where('module_type', $this->module()->value)
            ->where('election_schedule_id', $scheduleId)
            ->where('nim', $nim)
            ->when($ignoreCandidateId !== null, fn ($q) => $q->where('id', '!=', $ignoreCandidateId))
            ->exists();
    }

    public function create(array $data): Candidate
    {
        $data['module_type'] = $this->module()->value;

        return Candidate::query()->create($data);
    }

    public function update(Candidate $candidate, array $data): Candidate
    {
        $data['module_type'] = $this->module()->value;
        $candidate->update($data);

        return $candidate->refresh();
    }

    public function delete(Candidate $candidate): bool
    {
        return (bool) $candidate->delete();
    }

    public function countBySchedule(?int $scheduleId = null, ?int $facultyId = null, ?string $nimPrefix = null): int
    {
        $prefix = $nimPrefix !== null ? trim($nimPrefix) : '';

        return Candidate::query()
            ->where('module_type', $this->module()->value)
            ->when($scheduleId !== null, fn ($q) => $q->where('election_schedule_id', $scheduleId))
            ->when($facultyId !== null, fn ($q) => $q->where('faculty_id', $facultyId))
            ->when($prefix !== '', fn ($q) => $q->where('nim', 'like', addcslashes($prefix, '\\%_').'%'))
            ->count();
    }

    public function getWithVoteCounts(int $scheduleId, ?int $facultyId = null, ?string $nimPrefix = null): Collection
    {
        $prefix = $nimPrefix !== null ? trim($nimPrefix) : '';

        return Candidate::query()
            ->with(['faculty'])
            ->withCount([
                'votes as votes_count' => fn ($q) => $q->where('election_schedule_id', $scheduleId),
            ])
            ->where('module_type', $this->module()->value)
            ->where('election_schedule_id', $scheduleId)
            ->when($facultyId !== null, fn ($q) => $q->where('faculty_id', $facultyId))
            ->when($prefix !== '', fn ($q) => $q->where('nim', 'like', addcslashes($prefix, '\\%_').'%'))
            ->orderByDesc('votes_count')
            ->orderBy('name')
            ->get();
    }
}
