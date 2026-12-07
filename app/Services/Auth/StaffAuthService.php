<?php

namespace App\Services\Auth;

use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StaffAuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    public function login(string $email, string $password, bool $remember = false): User
    {
        $user = $this->users->findByEmail($email);

        if (! $user || ! $user->password || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak valid.',
            ]);
        }

        if (! in_array($user->role, [UserRole::ADMIN, UserRole::PIMPINAN], true)) {
            throw ValidationException::withMessages([
                'email' => 'Akun mahasiswa wajib masuk menggunakan SSO UNIMED.',
            ]);
        }

        Auth::login($user, $remember);
        request()->session()->regenerate();

        return $user;
    }

    public function logout(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
