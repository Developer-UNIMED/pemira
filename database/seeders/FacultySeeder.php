<?php

namespace Database\Seeders;

use App\Models\Faculty;
use Illuminate\Database\Seeder;

class FacultySeeder extends Seeder
{
    public function run(): void
    {
        $faculties = [
            ['code' => 'FIP', 'name' => 'Fakultas Ilmu Pendidikan', 'nim_prefix' => '1'],
            ['code' => 'FBS', 'name' => 'Fakultas Bahasa dan Seni', 'nim_prefix' => '2'],
            ['code' => 'FIS', 'name' => 'Fakultas Ilmu Sosial', 'nim_prefix' => '3'],
            ['code' => 'FMIPA', 'name' => 'Fakultas Matematika dan Ilmu Pengetahuan Alam', 'nim_prefix' => '4'],
            ['code' => 'FT', 'name' => 'Fakultas Teknik', 'nim_prefix' => '5'],
            ['code' => 'FIK', 'name' => 'Fakultas Ilmu Keolahragaan', 'nim_prefix' => '6'],
            ['code' => 'FE', 'name' => 'Fakultas Ekonomi', 'nim_prefix' => '7'],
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
