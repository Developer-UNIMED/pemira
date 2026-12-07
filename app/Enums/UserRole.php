<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'admin';
    case PIMPINAN = 'pimpinan';
    case MAHASISWA = 'mahasiswa';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Admin',
            self::PIMPINAN => 'Pimpinan',
            self::MAHASISWA => 'Mahasiswa',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::ADMIN => 'admin.dashboard',
            self::PIMPINAN => 'pimpinan.results.index',
            self::MAHASISWA => 'mahasiswa.dashboard',
        };
    }
}
