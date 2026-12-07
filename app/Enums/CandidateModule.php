<?php

namespace App\Enums;

enum CandidateModule: string
{
    case SEMA = 'sema';
    case SEMAF = 'semaf';

    public function label(): string
    {
        return match ($this) {
            self::SEMA => 'SEMA (Senat Mahasiswa Universitas)',
            self::SEMAF => 'SEMAF (Senat Mahasiswa Fakultas)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::SEMA => 'SEMA',
            self::SEMAF => 'SEMAF',
        };
    }

    public function requiresFaculty(): bool
    {
        return $this === self::SEMAF;
    }
}
