<?php

namespace App\Repositories\Eloquent;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;

class EloquentUserRepository implements UserRepositoryInterface
{
    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }

    public function findByKeycloakSub(string $sub): ?User
    {
        return User::query()->where('keycloak_sub', $sub)->first();
    }

    public function findByKodeIdentitas(string $kodeIdentitas): ?User
    {
        return User::query()->where('kode_identitas', $kodeIdentitas)->first();
    }

    public function create(array $data): User
    {
        return User::query()->create($data);
    }

    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user->refresh();
    }

    public function countByRole(UserRole $role): int
    {
        return User::query()->where('role', $role->value)->count();
    }
}
