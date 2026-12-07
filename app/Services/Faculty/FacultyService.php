<?php

namespace App\Services\Faculty;

use App\Exceptions\VotingException;
use App\Models\Faculty;
use App\Repositories\Contracts\FacultyRepositoryInterface;
use App\Services\Landing\LandingDataService;
use Illuminate\Database\Eloquent\Collection;

class FacultyService
{
    public function __construct(
        private readonly FacultyRepositoryInterface $faculties,
    ) {}

    /**
     * @return Collection<int, Faculty>
     */
    public function listAll(): Collection
    {
        return $this->faculties->all();
    }

    public function findOrFail(int $id): Faculty
    {
        $faculty = $this->faculties->findById($id);

        if (! $faculty) {
            throw new VotingException('Fakultas tidak ditemukan.');
        }

        return $faculty;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Faculty
    {
        $faculty = $this->faculties->create([
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'nim_prefix' => isset($data['nim_prefix']) && $data['nim_prefix'] !== ''
                ? trim((string) $data['nim_prefix'])
                : null,
        ]);

        LandingDataService::clearCache();

        return $faculty;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): Faculty
    {
        $faculty = $this->findOrFail($id);

        $updated = $this->faculties->update($faculty, [
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'nim_prefix' => isset($data['nim_prefix']) && $data['nim_prefix'] !== ''
                ? trim((string) $data['nim_prefix'])
                : null,
        ]);

        LandingDataService::clearCache();

        return $updated;
    }

    public function delete(int $id): void
    {
        $faculty = $this->findOrFail($id);

        if ($this->faculties->hasCandidates($faculty->id)) {
            throw new VotingException('Fakultas tidak dapat dihapus karena masih memiliki data calon.');
        }

        $this->faculties->delete($faculty);
        LandingDataService::clearCache();
    }
}
