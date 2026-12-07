<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@unimed.ac.id'],
            [
                'name' => 'Administrator PEMIRA UNIMED',
                'password' => Hash::make('password'),
                'role' => UserRole::ADMIN,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'pimpinan@unimed.ac.id'],
            [
                'name' => 'Pimpinan Universitas Negeri Medan',
                'password' => Hash::make('password'),
                'role' => UserRole::PIMPINAN,
                'email_verified_at' => now(),
            ]
        );
    }
}
