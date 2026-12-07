<?php

namespace App\Services\Modules;

use App\Enums\CandidateModule;
use App\Exceptions\VotingException;
use App\Models\Candidate;
use App\Repositories\Contracts\CandidateRepositoryInterface;
use App\Repositories\Contracts\VoteRepositoryInterface;
use App\Services\Landing\LandingDataService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

abstract class BaseCandidateService
{
    public function __construct(
        protected readonly CandidateRepositoryInterface $repository,
        protected readonly VoteRepositoryInterface $votes,
    ) {}

    abstract protected function module(): CandidateModule;

    /**
     * @return Collection<int, Candidate>
     */
    public function list(?int $scheduleId = null, ?int $facultyId = null, ?string $nimPrefix = null): Collection
    {
        return $this->repository->getByModule($scheduleId, $facultyId, $nimPrefix);
    }

    public function findOrFail(int $id): Candidate
    {
        $candidate = $this->repository->findByIdAndModule($id);

        if (! $candidate) {
            throw new VotingException('Data calon tidak ditemukan.');
        }

        return $candidate;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $photo = null): Candidate
    {
        $scheduleId = (int) $data['election_schedule_id'];
        $nim = trim((string) $data['nim']);
        $facultyId = $this->module()->requiresFaculty()
            ? (int) $data['faculty_id']
            : null;

        if ($this->repository->existsNim($scheduleId, $nim)) {
            throw ValidationException::withMessages([
                'nim' => 'NIM calon sudah terdaftar pada jadwal dan modul ini.',
            ]);
        }

        $photoPath = $photo ? $this->storePhoto($photo) : null;

        $candidate = $this->repository->create([
            'election_schedule_id' => $scheduleId,
            'module_type' => $this->module()->value,
            'faculty_id' => $facultyId,
            'name' => trim((string) $data['name']),
            'nim' => $nim,
            'photo_path' => $photoPath,
        ]);

        LandingDataService::clearCache();

        return $candidate;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data, ?UploadedFile $photo = null): Candidate
    {
        $candidate = $this->findOrFail($id);
        $scheduleId = (int) $data['election_schedule_id'];
        $nim = trim((string) $data['nim']);
        $facultyId = $this->module()->requiresFaculty()
            ? (int) $data['faculty_id']
            : null;

        if ($this->repository->existsNim($scheduleId, $nim, $candidate->id)) {
            throw ValidationException::withMessages([
                'nim' => 'NIM calon sudah terdaftar pada jadwal dan modul ini.',
            ]);
        }

        $photoPath = $candidate->photo_path;
        if ($photo) {
            $newPath = $this->storePhoto($photo);
            $this->deletePhoto($candidate->photo_path);
            $photoPath = $newPath;
        }

        $updated = $this->repository->update($candidate, [
            'election_schedule_id' => $scheduleId,
            'module_type' => $this->module()->value,
            'faculty_id' => $facultyId,
            'name' => trim((string) $data['name']),
            'nim' => $nim,
            'photo_path' => $photoPath,
        ]);

        LandingDataService::clearCache();

        return $updated;
    }

    public function delete(int $id): void
    {
        $candidate = $this->findOrFail($id);

        $this->deletePhoto($candidate->photo_path);
        $this->repository->delete($candidate);
        LandingDataService::clearCache();
    }

    public function count(?int $scheduleId = null, ?int $facultyId = null): int
    {
        return $this->repository->countBySchedule($scheduleId, $facultyId);
    }

    private function storePhoto(UploadedFile $photo): string
    {
        return $photo->store('candidates/'.$this->module()->value, 'public');
    }

    private function deletePhoto(?string $photoPath): void
    {
        if (! $photoPath || str_starts_with($photoPath, 'http://') || str_starts_with($photoPath, 'https://')) {
            return;
        }

        if (Storage::disk('public')->exists($photoPath)) {
            Storage::disk('public')->delete($photoPath);
        }
    }
}
