<?php

namespace App\Services\Voting;

use App\Enums\CandidateModule;
use App\Models\Candidate;
use App\Models\ElectionSchedule;
use App\Models\Faculty;
use App\Repositories\Contracts\FacultyRepositoryInterface;
use App\Repositories\Contracts\ScheduleRepositoryInterface;
use App\Repositories\Contracts\SemaRepositoryInterface;
use App\Repositories\Contracts\SemafRepositoryInterface;
use App\Repositories\Contracts\VoteRepositoryInterface;
use Illuminate\Support\Collection;

class VotingResultService
{
    public function __construct(
        private readonly ScheduleRepositoryInterface $schedules,
        private readonly FacultyRepositoryInterface $faculties,
        private readonly SemaRepositoryInterface $semaRepository,
        private readonly SemafRepositoryInterface $semafRepository,
        private readonly VoteRepositoryInterface $votes,
    ) {}

    /**
     * @return array{
     *     is_ongoing: bool,
     *     schedule: ?ElectionSchedule,
     *     activeSchedule: ?ElectionSchedule,
     *     sema: array{total_votes: int, candidates: array<int, array<string, mixed>>},
     *     semaf: array{total_votes: int, groups: array<int, array<string, mixed>>},
     *     summary: array{total_sema_votes: int, total_semaf_votes: int, total_voters: int}
     * }
     */
    public function getOngoingDashboardResults(int $limit = 5): array
    {
        $activeSchedule = $this->schedules->getActive();

        if (! $activeSchedule || ! $activeSchedule->isOpen()) {
            return [
                'is_ongoing' => false,
                'schedule' => null,
                'activeSchedule' => $activeSchedule,
                'sema' => [
                    'total_votes' => 0,
                    'candidates' => [],
                ],
                'semaf' => [
                    'total_votes' => 0,
                    'groups' => [],
                ],
                'summary' => [
                    'total_sema_votes' => 0,
                    'total_semaf_votes' => 0,
                    'total_voters' => 0,
                ],
            ];
        }

        $semaCandidates = $this->semaRepository->getWithVoteCounts($activeSchedule->id);
        $totalSemaVotes = (int) $semaCandidates->sum('votes_count');
        $semaRows = $this->mapCandidatesWithPercentage($semaCandidates, $totalSemaVotes, $limit);

        $allFaculties = $this->faculties->all();
        $semafCandidates = $this->semafRepository->getWithVoteCounts($activeSchedule->id);
        $totalSemafVotes = (int) $semafCandidates->sum('votes_count');
        $groupedByFaculty = $semafCandidates->groupBy('faculty_id');

        $semafGroups = [];
        foreach ($allFaculties as $faculty) {
            $items = $groupedByFaculty->get($faculty->id, collect());
            $facultyVotes = (int) $items->sum('votes_count');

            $semafGroups[] = [
                'faculty' => $faculty,
                'total_votes' => $facultyVotes,
                'candidates' => $this->mapCandidatesWithPercentage($items, $facultyVotes, $limit),
            ];
        }

        return [
            'is_ongoing' => true,
            'schedule' => $activeSchedule,
            'activeSchedule' => $activeSchedule,
            'sema' => [
                'total_votes' => $totalSemaVotes,
                'candidates' => $semaRows,
            ],
            'semaf' => [
                'total_votes' => $totalSemafVotes,
                'groups' => $semafGroups,
            ],
            'summary' => [
                'total_sema_votes' => $this->votes->countByScheduleAndModule($activeSchedule->id, CandidateModule::SEMA),
                'total_semaf_votes' => $this->votes->countByScheduleAndModule($activeSchedule->id, CandidateModule::SEMAF),
                'total_voters' => $this->votes->countDistinctVoters($activeSchedule->id),
            ],
        ];
    }

    /**
     * @return array{
     *     schedules: \Illuminate\Database\Eloquent\Collection<int, ElectionSchedule>,
     *     selectedSchedule: ?ElectionSchedule,
     *     faculties: \Illuminate\Database\Eloquent\Collection<int, Faculty>,
     *     selectedFacultyId: ?int,
     *     total_votes: int,
     *     candidates: array<int, array<string, mixed>>
     * }
     */
    public function getSemaReport(?int $scheduleId = null, ?int $facultyId = null): array
    {
        $allSchedules = $this->schedules->allOrdered();
        $allFaculties = $this->faculties->all();
        $selectedSchedule = $this->resolveSchedule($scheduleId);

        if (! $selectedSchedule) {
            return [
                'schedules' => $allSchedules,
                'selectedSchedule' => null,
                'faculties' => $allFaculties,
                'selectedFacultyId' => $facultyId,
                'total_votes' => 0,
                'candidates' => [],
            ];
        }

        $nimPrefix = null;
        if ($facultyId !== null) {
            /** @var ?Faculty $selectedFaculty */
            $selectedFaculty = $allFaculties->firstWhere('id', $facultyId);
            $prefix = trim((string) ($selectedFaculty?->nim_prefix ?? ''));

            if ($prefix === '') {
                return [
                    'schedules' => $allSchedules,
                    'selectedSchedule' => $selectedSchedule,
                    'faculties' => $allFaculties,
                    'selectedFacultyId' => $facultyId,
                    'total_votes' => 0,
                    'candidates' => [],
                ];
            }

            $nimPrefix = $prefix;
        }

        $semaCandidates = $this->semaRepository->getWithVoteCounts($selectedSchedule->id, null, $nimPrefix);
        $totalSemaVotes = (int) $semaCandidates->sum('votes_count');

        $prefixMap = $allFaculties
            ->filter(fn (Faculty $faculty): bool => trim((string) $faculty->nim_prefix) !== '')
            ->sortByDesc(fn (Faculty $faculty): int => mb_strlen(trim((string) $faculty->nim_prefix)))
            ->values();

        $rows = $semaCandidates->map(function (Candidate $candidate) use ($totalSemaVotes, $prefixMap): array {
            $votesCount = (int) $candidate->votes_count;
            $nim = trim((string) $candidate->nim);
            $resolvedFaculty = $candidate->faculty ?? $prefixMap->first(
                fn (Faculty $faculty): bool => str_starts_with($nim, trim((string) $faculty->nim_prefix))
            );

            return [
                'candidate' => $candidate,
                'faculty' => $resolvedFaculty,
                'votes_count' => $votesCount,
                'percentage' => $totalSemaVotes > 0
                    ? round(($votesCount / $totalSemaVotes) * 100, 2)
                    : 0.0,
            ];
        })->values()->all();

        return [
            'schedules' => $allSchedules,
            'selectedSchedule' => $selectedSchedule,
            'faculties' => $allFaculties,
            'selectedFacultyId' => $facultyId,
            'total_votes' => $totalSemaVotes,
            'candidates' => $rows,
        ];
    }

    /**
     * @return array{
     *     schedules: \Illuminate\Database\Eloquent\Collection<int, ElectionSchedule>,
     *     selectedSchedule: ?ElectionSchedule,
     *     faculties: \Illuminate\Database\Eloquent\Collection<int, Faculty>,
     *     selectedFacultyId: ?int,
     *     total_votes: int,
     *     candidates: array<int, array<string, mixed>>
     * }
     */
    public function getSemafReport(?int $scheduleId = null, ?int $facultyId = null): array
    {
        $allSchedules = $this->schedules->allOrdered();
        $allFaculties = $this->faculties->all();
        $selectedSchedule = $this->resolveSchedule($scheduleId);

        if (! $selectedSchedule) {
            return [
                'schedules' => $allSchedules,
                'selectedSchedule' => null,
                'faculties' => $allFaculties,
                'selectedFacultyId' => $facultyId,
                'total_votes' => 0,
                'candidates' => [],
            ];
        }

        $semafCandidates = $this->semafRepository->getWithVoteCounts($selectedSchedule->id, $facultyId);
        $totalSemafVotes = (int) $semafCandidates->sum('votes_count');

        $facultyTotals = $semafCandidates
            ->groupBy('faculty_id')
            ->map(fn (Collection $items): int => (int) $items->sum('votes_count'));

        $rows = $semafCandidates->map(function (Candidate $candidate) use ($facultyTotals): array {
            $votesCount = (int) $candidate->votes_count;
            $facultyTotal = (int) ($facultyTotals->get($candidate->faculty_id) ?? 0);

            return [
                'candidate' => $candidate,
                'faculty' => $candidate->faculty,
                'votes_count' => $votesCount,
                'percentage' => $facultyTotal > 0
                    ? round(($votesCount / $facultyTotal) * 100, 2)
                    : 0.0,
            ];
        })->values()->all();

        return [
            'schedules' => $allSchedules,
            'selectedSchedule' => $selectedSchedule,
            'faculties' => $allFaculties,
            'selectedFacultyId' => $facultyId,
            'total_votes' => $totalSemafVotes,
            'candidates' => $rows,
        ];
    }

    /**
     * Full multi-module export payload including ALL faculties for Excel sheets.
     *
     * @return array{
     *     schedule: ?ElectionSchedule,
     *     sema: array{total_votes: int, candidates: array<int, array<string, mixed>>},
     *     semaf: array{total_votes: int, groups: array<int, array<string, mixed>>}
     * }
     */
    public function getAllResultsForExport(?int $scheduleId = null): array
    {
        $selectedSchedule = $this->resolveSchedule($scheduleId);
        $allFaculties = $this->faculties->all();

        if (! $selectedSchedule) {
            return [
                'schedule' => null,
                'sema' => ['total_votes' => 0, 'candidates' => []],
                'semaf' => [
                    'total_votes' => 0,
                    'groups' => $allFaculties->map(fn (Faculty $faculty): array => [
                        'faculty' => $faculty,
                        'total_votes' => 0,
                        'candidates' => [],
                    ])->values()->all(),
                ],
            ];
        }

        $semaCandidates = $this->semaRepository->getWithVoteCounts($selectedSchedule->id);
        $totalSemaVotes = (int) $semaCandidates->sum('votes_count');

        $semafCandidates = $this->semafRepository->getWithVoteCounts($selectedSchedule->id);
        $totalSemafVotes = (int) $semafCandidates->sum('votes_count');
        $groupedByFaculty = $semafCandidates->groupBy('faculty_id');

        $semafGroups = [];
        foreach ($allFaculties as $faculty) {
            $items = $groupedByFaculty->get($faculty->id, collect());
            $facultyVotes = (int) $items->sum('votes_count');

            $semafGroups[] = [
                'faculty' => $faculty,
                'total_votes' => $facultyVotes,
                'candidates' => $this->mapCandidatesWithPercentage($items, $facultyVotes),
            ];
        }

        return [
            'schedule' => $selectedSchedule,
            'sema' => [
                'total_votes' => $totalSemaVotes,
                'candidates' => $this->mapCandidatesWithPercentage($semaCandidates, $totalSemaVotes),
            ],
            'semaf' => [
                'total_votes' => $totalSemafVotes,
                'groups' => $semafGroups,
            ],
        ];
    }

    /**
     * @return array{
     *     schedules: \Illuminate\Database\Eloquent\Collection<int, ElectionSchedule>,
     *     selectedSchedule: ?ElectionSchedule,
     *     faculties: \Illuminate\Database\Eloquent\Collection<int, Faculty>,
     *     selectedFacultyId: ?int,
     *     sema: array{total_votes: int, candidates: array<int, array<string, mixed>>},
     *     semaf: array{total_votes: int, groups: array<int, array<string, mixed>>},
     *     summary: array{total_sema_votes: int, total_semaf_votes: int, total_voters: int}
     * }
     */
    public function getResults(?int $scheduleId = null, ?int $facultyId = null): array
    {
        $allSchedules = $this->schedules->allOrdered();
        $allFaculties = $this->faculties->all();
        $selectedSchedule = $this->resolveSchedule($scheduleId);

        if (! $selectedSchedule) {
            return [
                'schedules' => $allSchedules,
                'selectedSchedule' => null,
                'faculties' => $allFaculties,
                'selectedFacultyId' => $facultyId,
                'sema' => [
                    'total_votes' => 0,
                    'candidates' => [],
                ],
                'semaf' => [
                    'total_votes' => 0,
                    'groups' => [],
                ],
                'summary' => [
                    'total_sema_votes' => 0,
                    'total_semaf_votes' => 0,
                    'total_voters' => 0,
                ],
            ];
        }

        $semaCandidates = $this->semaRepository->getWithVoteCounts($selectedSchedule->id);
        $totalSemaVotes = (int) $semaCandidates->sum('votes_count');
        $semaRows = $this->mapCandidatesWithPercentage($semaCandidates, $totalSemaVotes);

        $semafCandidates = $this->semafRepository->getWithVoteCounts($selectedSchedule->id, $facultyId);
        $totalSemafVotes = (int) $semafCandidates->sum('votes_count');

        $groupedByFaculty = $semafCandidates->groupBy('faculty_id');
        $targetFaculties = $facultyId !== null
            ? $allFaculties->where('id', $facultyId)
            : $allFaculties;

        $semafGroups = [];
        foreach ($targetFaculties as $faculty) {
            $items = $groupedByFaculty->get($faculty->id, collect());
            if ($items->isEmpty() && $facultyId === null) {
                continue;
            }

            $facultyVotes = (int) $items->sum('votes_count');
            $semafGroups[] = [
                'faculty' => $faculty,
                'total_votes' => $facultyVotes,
                'candidates' => $this->mapCandidatesWithPercentage($items, $facultyVotes),
            ];
        }

        return [
            'schedules' => $allSchedules,
            'selectedSchedule' => $selectedSchedule,
            'faculties' => $allFaculties,
            'selectedFacultyId' => $facultyId,
            'sema' => [
                'total_votes' => $totalSemaVotes,
                'candidates' => $semaRows,
            ],
            'semaf' => [
                'total_votes' => $totalSemafVotes,
                'groups' => $semafGroups,
            ],
            'summary' => [
                'total_sema_votes' => $this->votes->countByScheduleAndModule($selectedSchedule->id, CandidateModule::SEMA),
                'total_semaf_votes' => $this->votes->countByScheduleAndModule($selectedSchedule->id, CandidateModule::SEMAF),
                'total_voters' => $this->votes->countDistinctVoters($selectedSchedule->id),
            ],
        ];
    }

    private function resolveSchedule(?int $scheduleId): ?ElectionSchedule
    {
        return $scheduleId !== null
            ? $this->schedules->findById($scheduleId)
            : ($this->schedules->getActive() ?? $this->schedules->getLatest());
    }

    /**
     * @param  Collection<int, Candidate>  $candidates
     * @return array<int, array<string, mixed>>
     */
    private function mapCandidatesWithPercentage(Collection $candidates, int $totalVotes, ?int $limit = null): array
    {
        $sliced = $limit !== null ? $candidates->take($limit) : $candidates;

        return $sliced->map(function (Candidate $candidate) use ($totalVotes): array {
            $votesCount = (int) $candidate->votes_count;

            return [
                'candidate' => $candidate,
                'votes_count' => $votesCount,
                'percentage' => $totalVotes > 0
                    ? round(($votesCount / $totalVotes) * 100, 2)
                    : 0.0,
            ];
        })->values()->all();
    }
}
