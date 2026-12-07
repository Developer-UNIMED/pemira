<?php

namespace App\Repositories\Eloquent;

use App\Models\Candidate;
use App\Models\Faculty;
use App\Repositories\Contracts\FacultyRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class EloquentFacultyRepository implements FacultyRepositoryInterface
{
    public function all(): Collection
    {
        return Faculty::query()->orderBy('name')->get();
    }

    public function findById(int $id): ?Faculty
    {
        return Faculty::query()->find($id);
    }

    public function findByNimPrefix(string $prefix): ?Faculty
    {
        return Faculty::query()->where('nim_prefix', $prefix)->first();
    }

    public function findByCodeOrName(string $keyword): ?Faculty
    {
        $normalized = mb_strtolower(trim($keyword));

        if ($normalized === '') {
            return null;
        }

        return Faculty::query()
            ->whereRaw('LOWER(code) = ?', [$normalized])
            ->orWhereRaw('LOWER(name) = ?', [$normalized])
            ->orWhereRaw('LOWER(name) LIKE ?', ['%'.$normalized.'%'])
            ->first();
    }

    public function create(array $data): Faculty
    {
        return Faculty::query()->create($data);
    }

    public function update(Faculty $faculty, array $data): Faculty
    {
        $faculty->update($data);

        return $faculty->refresh();
    }

    public function delete(Faculty $faculty): bool
    {
        return (bool) $faculty->delete();
    }

    public function hasCandidates(int $facultyId): bool
    {
        return Candidate::query()->where('faculty_id', $facultyId)->exists();
    }
}
