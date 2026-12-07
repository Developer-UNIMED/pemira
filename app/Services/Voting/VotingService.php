<?php

namespace App\Services\Voting;

use App\Enums\CandidateModule;
use App\Exceptions\VotingException;
use App\Models\Candidate;
use App\Models\User;
use App\Models\Vote;
use App\Repositories\Contracts\SemaRepositoryInterface;
use App\Repositories\Contracts\SemafRepositoryInterface;
use App\Repositories\Contracts\VoteRepositoryInterface;
use App\Services\Schedule\ElectionScheduleService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class VotingService
{
    public function __construct(
        private readonly ElectionScheduleService $scheduleService,
        private readonly SemaRepositoryInterface $semaRepository,
        private readonly SemafRepositoryInterface $semafRepository,
        private readonly VoteRepositoryInterface $votes,
    ) {}

    /**
     * @return array{
     *     scheduleState: array{schedule: ?\App\Models\ElectionSchedule, status: string, is_open: bool, message: string},
     *     voted: array<string, bool>,
     *     semaCount: int,
     *     semafCount: int
     * }
     */
    public function getDashboardSummary(User $mahasiswa): array
    {
        $scheduleState = $this->scheduleService->getScheduleState();
        $schedule = $scheduleState['schedule'];

        if (! $schedule) {
            return [
                'scheduleState' => $scheduleState,
                'voted' => [
                    CandidateModule::SEMA->value => false,
                    CandidateModule::SEMAF->value => false,
                ],
                'semaCount' => 0,
                'semafCount' => 0,
            ];
        }

        $voted = $this->votes->getVotedModulesMap($schedule->id, $mahasiswa->id);
        $nimPrefix = $this->resolveMahasiswaNimPrefix($mahasiswa);
        $semaCount = $nimPrefix !== null
            ? $this->semaRepository->countBySchedule($schedule->id, null, $nimPrefix)
            : 0;
        $semafCount = $mahasiswa->faculty_id !== null
            ? $this->semafRepository->countBySchedule($schedule->id, $mahasiswa->faculty_id)
            : 0;

        return [
            'scheduleState' => $scheduleState,
            'voted' => $voted,
            'semaCount' => $semaCount,
            'semafCount' => $semafCount,
        ];
    }

    /**
     * @return Collection<int, Candidate>
     */
    public function getCandidatesForMahasiswa(User $mahasiswa, CandidateModule $module): Collection
    {
        $schedule = $this->scheduleService->getActiveSchedule();

        if (! $schedule) {
            return new Collection;
        }

        if ($module === CandidateModule::SEMA) {
            $nimPrefix = $this->resolveMahasiswaNimPrefix($mahasiswa);

            if ($nimPrefix === null) {
                return new Collection;
            }

            return $this->semaRepository->getByModule($schedule->id, null, $nimPrefix);
        }

        if ($mahasiswa->faculty_id === null) {
            return new Collection;
        }

        return $this->semafRepository->getByModule($schedule->id, $mahasiswa->faculty_id);
    }

    public function hasVoted(User $mahasiswa, CandidateModule $module): bool
    {
        $schedule = $this->scheduleService->getActiveSchedule();

        if (! $schedule) {
            return false;
        }

        return $this->votes->hasVoted($schedule->id, $mahasiswa->id, $module);
    }

    public function castVote(User $mahasiswa, CandidateModule $module, int $candidateId): Vote
    {
        if (! $mahasiswa->isMahasiswa()) {
            throw new VotingException('Hanya akun mahasiswa yang diperbolehkan melakukan voting.');
        }

        $schedule = $this->scheduleService->getActiveSchedule();

        if (! $schedule || ! $schedule->isOpen()) {
            throw new VotingException('Voting saat ini sedang ditutup atau di luar rentang waktu yang ditentukan.');
        }

        $repository = $module === CandidateModule::SEMA ? $this->semaRepository : $this->semafRepository;
        $candidate = $repository->findByIdAndModule($candidateId);

        if (! $candidate || (int) $candidate->election_schedule_id !== (int) $schedule->id) {
            throw new VotingException('Calon tidak valid untuk jadwal pemilihan yang sedang aktif.');
        }

        if ($module === CandidateModule::SEMA) {
            $nimPrefix = $this->resolveMahasiswaNimPrefix($mahasiswa);

            if ($nimPrefix === null || ! str_starts_with(trim((string) $candidate->nim), $nimPrefix)) {
                throw new VotingException('Anda hanya dapat memilih calon SEMA dari fakultas Anda sendiri.');
            }
        }

        if ($module === CandidateModule::SEMAF) {
            if ($mahasiswa->faculty_id === null || (int) $candidate->faculty_id !== (int) $mahasiswa->faculty_id) {
                throw new VotingException('Anda hanya dapat memilih calon SEMAF dari fakultas Anda sendiri.');
            }
        }

        try {
            return DB::transaction(function () use ($schedule, $mahasiswa, $candidate, $module): Vote {
                if ($this->votes->hasVoted($schedule->id, $mahasiswa->id, $module)) {
                    throw new VotingException("Anda sudah memberikan suara untuk {$module->shortLabel()}.");
                }

                return $this->votes->create([
                    'election_schedule_id' => $schedule->id,
                    'user_id' => $mahasiswa->id,
                    'candidate_id' => $candidate->id,
                    'module_type' => $module->value,
                    'voted_at' => now(),
                ]);
            });
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                throw new VotingException("Anda sudah memberikan suara untuk {$module->shortLabel()}.");
            }

            throw $e;
        }
    }

    public function resolveMahasiswaNimPrefix(User $mahasiswa): ?string
    {
        if ($mahasiswa->faculty_id !== null && ! $mahasiswa->relationLoaded('faculty')) {
            $mahasiswa->load('faculty');
        }

        $facultyPrefix = trim((string) ($mahasiswa->faculty?->nim_prefix ?? ''));
        if ($facultyPrefix !== '') {
            return $facultyPrefix;
        }

        $nim = trim((string) ($mahasiswa->kode_identitas ?? ''));
        if ($nim !== '') {
            return mb_substr($nim, 0, 1);
        }

        return null;
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        return (string) $e->getCode() === '23000';
    }
}
