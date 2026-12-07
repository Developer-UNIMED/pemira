<?php

namespace App\Services\Modules;

use App\Enums\CandidateModule;
use App\Models\Candidate;
use App\Models\Faculty;
use App\Repositories\Contracts\SemaRepositoryInterface;
use App\Repositories\Contracts\VoteRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class SemaService extends BaseCandidateService
{
    public function __construct(
        SemaRepositoryInterface $repository,
        VoteRepositoryInterface $votes,
    ) {
        parent::__construct($repository, $votes);
    }

    protected function module(): CandidateModule
    {
        return CandidateModule::SEMA;
    }

    /**
     * List SEMA candidates optionally filtered by faculty NIM prefix,
     * and attach resolved Faculty relation in-memory from each candidate's NIM.
     *
     * @param  Collection<int, Faculty>  $faculties
     * @return Collection<int, Candidate>
     */
    public function listWithFacultyFilter(?int $scheduleId, ?int $facultyId, Collection $faculties): Collection
    {
        $nimPrefix = null;

        if ($facultyId !== null) {
            /** @var ?Faculty $selectedFaculty */
            $selectedFaculty = $faculties->firstWhere('id', $facultyId);
            $prefix = trim((string) ($selectedFaculty?->nim_prefix ?? ''));

            if ($prefix === '') {
                return new Collection;
            }

            $nimPrefix = $prefix;
        }

        $candidates = $this->list($scheduleId, null, $nimPrefix);

        $prefixMap = $faculties
            ->filter(fn (Faculty $faculty): bool => trim((string) $faculty->nim_prefix) !== '')
            ->sortByDesc(fn (Faculty $faculty): int => mb_strlen(trim((string) $faculty->nim_prefix)))
            ->values();

        foreach ($candidates as $candidate) {
            if ($candidate->faculty_id !== null) {
                continue;
            }

            $nim = trim((string) $candidate->nim);
            $matched = $prefixMap->first(
                fn (Faculty $faculty): bool => str_starts_with($nim, trim((string) $faculty->nim_prefix))
            );

            $candidate->setRelation('faculty', $matched);
        }

        return $candidates;
    }
}
