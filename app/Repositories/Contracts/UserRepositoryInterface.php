<?php

namespace App\Repositories\Contracts;

use App\Enums\UserRole;
use App\Models\User;

interface UserRepositoryInterface
{
    public function findByEmail(string $email): ?User;

    public function findByKeycloakSub(string $sub): ?User;

    public function findByKodeIdentitas(string $kodeIdentitas): ?User;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User;

    public function countByRole(UserRole $role): int;
}
