<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'admin';
    case MAHASISWA = 'mahasiswa';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Admin',
            self::MAHASISWA => 'Mahasiswa',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::ADMIN => 'admin.dashboard',
            self::MAHASISWA => 'mahasiswa.dashboard',
        };
    }
}
