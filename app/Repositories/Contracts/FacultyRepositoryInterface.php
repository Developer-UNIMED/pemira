<?php

namespace App\Repositories\Contracts;

use App\Models\Faculty;
use Illuminate\Database\Eloquent\Collection;

interface FacultyRepositoryInterface
{
    /**
     * @return Collection<int, Faculty>
     */
    public function all(): Collection;

    public function findById(int $id): ?Faculty;

    public function findByNimPrefix(string $prefix): ?Faculty;

    public function findByCodeOrName(string $keyword): ?Faculty;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Faculty;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Faculty $faculty, array $data): Faculty;

    public function delete(Faculty $faculty): bool;

    public function hasCandidates(int $facultyId): bool;
}
