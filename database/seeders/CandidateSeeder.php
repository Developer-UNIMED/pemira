<?php

namespace Database\Seeders;

use App\Enums\CandidateModule;
use App\Models\Candidate;
use App\Models\ElectionSchedule;
use App\Models\Faculty;
use App\Support\AvatarGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class CandidateSeeder extends Seeder
{
    public function run(): void
    {
        $schedule = ElectionSchedule::query()->where('is_active', true)->first();

        if (! $schedule) {
            return;
        }

        $semaCandidates = [
            ['name' => 'Rizky Pratama Siregar', 'nim' => '4223250011'],
            ['name' => 'Nadia Putri Harahap', 'nim' => '7223140024'],
            ['name' => 'Bagas Aditya Nasution', 'nim' => '5223120008'],
        ];

        foreach ($semaCandidates as $index => $data) {
            $photoPath = $this->storeSeedAvatar(CandidateModule::SEMA, $data['nim'], $data['name'], $index);

            Candidate::query()->updateOrCreate(
                [
                    'election_schedule_id' => $schedule->id,
                    'module_type' => CandidateModule::SEMA->value,
                    'nim' => $data['nim'],
                ],
                [
                    'faculty_id' => null,
                    'name' => $data['name'],
                    'photo_path' => $photoPath,
                ]
            );
        }

        $fmipa = Faculty::query()->where('code', 'FMIPA')->first();
        $ft = Faculty::query()->where('code', 'FT')->first();

        if ($fmipa) {
            $fmipaCandidates = [
                ['name' => 'Andi Wijaya Lubis', 'nim' => '4233250002'],
                ['name' => 'Siti Rahma Hutabarat', 'nim' => '4233110019'],
            ];

            foreach ($fmipaCandidates as $index => $data) {
                $photoPath = $this->storeSeedAvatar(CandidateModule::SEMAF, $data['nim'], $data['name'], $index + 3);

                Candidate::query()->updateOrCreate(
                    [
                        'election_schedule_id' => $schedule->id,
                        'module_type' => CandidateModule::SEMAF->value,
                        'nim' => $data['nim'],
                    ],
                    [
                        'faculty_id' => $fmipa->id,
                        'name' => $data['name'],
                        'photo_path' => $photoPath,
                    ]
                );
            }
        }

        if ($ft) {
            $ftCandidates = [
                ['name' => 'Fajar Maulana Simanjuntak', 'nim' => '5233310015'],
                ['name' => 'Dina Marlina Panggabean', 'nim' => '5233220007'],
            ];

            foreach ($ftCandidates as $index => $data) {
                $photoPath = $this->storeSeedAvatar(CandidateModule::SEMAF, $data['nim'], $data['name'], $index + 5);

                Candidate::query()->updateOrCreate(
                    [
                        'election_schedule_id' => $schedule->id,
                        'module_type' => CandidateModule::SEMAF->value,
                        'nim' => $data['nim'],
                    ],
                    [
                        'faculty_id' => $ft->id,
                        'name' => $data['name'],
                        'photo_path' => $photoPath,
                    ]
                );
            }
        }
    }

    private function storeSeedAvatar(CandidateModule $module, string $nim, string $name, int $seed): string
    {
        $path = 'candidates/'.$module->value.'/'.$nim.'.svg';
        Storage::disk('public')->put($path, AvatarGenerator::svg($name, $seed));

        return $path;
    }
}
