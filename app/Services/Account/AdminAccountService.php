<?php

namespace App\Services\Account;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;

class AdminAccountService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProfile(User $admin, array $data): User
    {
        $payload = [
            'name' => trim((string) $data['name']),
            'email' => mb_strtolower(trim((string) $data['email'])),
        ];

        if (! empty($data['password'])) {
            $payload['password'] = (string) $data['password'];
        }

        return $this->users->update($admin, $payload);
    }
}
