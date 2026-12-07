<?php

namespace Database\Seeders;

use App\Models\Faculty;
use Illuminate\Database\Seeder;

class FacultySeeder extends Seeder
{
    public function run(): void
    {
        // Rename legacy codes if present in existing databases
        $legacyRenames = [
            'FIK' => 'FIKK',
            'FE' => 'FEB',
        ];

        foreach ($legacyRenames as $oldCode => $newCode) {
            $old = Faculty::query()->where('code', $oldCode)->first();
            $existsNew = Faculty::query()->where('code', $newCode)->exists();

            if ($old && ! $existsNew) {
                $old->update(['code' => $newCode]);
            }
        }

        $faculties = [
            ['code' => 'FIP', 'name' => 'Fakultas Ilmu Pendidikan', 'nim_prefix' => '1'],
            ['code' => 'FBS', 'name' => 'Fakultas Bahasa dan Seni', 'nim_prefix' => '2'],
            ['code' => 'FIS', 'name' => 'Fakultas Ilmu Sosial', 'nim_prefix' => '3'],
            ['code' => 'FMIPA', 'name' => 'Fakultas Matematika dan Ilmu Pengetahuan Alam', 'nim_prefix' => '4'],
            ['code' => 'FT', 'name' => 'Fakultas Teknik', 'nim_prefix' => '5'],
            ['code' => 'FIKK', 'name' => 'Fakultas Ilmu Keolahragaan dan Kesehatan', 'nim_prefix' => '6'],
            ['code' => 'FEB', 'name' => 'Fakultas Ekonomi dan Bisnis', 'nim_prefix' => '7'],
            ['code' => 'FK', 'name' => 'Fakultas Kedokteran', 'nim_prefix' => '9'],
        ];

        foreach ($faculties as $faculty) {
            Faculty::query()->updateOrCreate(
                ['code' => $faculty['code']],
                [
                    'name' => $faculty['name'],
                    'nim_prefix' => $faculty['nim_prefix'],
                ]
            );
        }
    }
}
