<?php

namespace Database\Seeders;

use App\Models\ElectionSchedule;
use Illuminate\Database\Seeder;

class ElectionScheduleSeeder extends Seeder
{
    public function run(): void
    {
        ElectionSchedule::query()->updateOrCreate(
            ['title' => 'PEMIRA UNIMED 2026'],
            [
                'start_at' => '2026-12-03 09:00:00',
                'end_at' => '2026-12-03 17:00:00',
                'is_active' => true,
            ]
        );
    }
}
