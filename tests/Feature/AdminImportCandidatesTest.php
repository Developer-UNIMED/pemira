<?php

namespace Tests\Feature;

use App\Enums\CandidateModule;
use App\Models\Candidate;
use App\Models\ElectionSchedule;
use App\Models\Faculty;
use App\Models\User;
use Database\Seeders\FacultySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AdminImportCandidatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_faculty_seeder_seeds_all_8_unimed_faculties_matching_excel(): void
    {
        $this->seed(FacultySeeder::class);

        $this->assertDatabaseCount('faculties', 8);
        $this->assertDatabaseHas('faculties', ['code' => 'FIKK', 'nim_prefix' => '6']);
        $this->assertDatabaseHas('faculties', ['code' => 'FEB', 'nim_prefix' => '7']);
        $this->assertDatabaseHas('faculties', ['code' => 'FK', 'nim_prefix' => '9']);
    }

    public function test_admin_can_import_sema_and_semaf_from_excel_with_direct_gdrive_photo_urls_and_dedup(): void
    {
        $this->seed(FacultySeeder::class);

        $admin = User::factory()->admin()->create();
        $schedule = ElectionSchedule::query()->create([
            'title' => 'PEMIRA UNIMED 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Form Responses 1');

        $sheet->fromArray([
            ['Timestamp', 'NAMA LENGKAP', 'NIM', 'Nomor WhatsApp Aktif', 'Prodi', 'Fakultas', 'PEMIRA TAHUN', 'Calon', 'Upload pasfoto berwarna (format JPG* / JPEG*)'],
            ['11/26/2026 13:25:00', 'Andika Sanjaya ', '7243540005', '085359422106', 'S-1 Ilmu Ekonomi', 'FEB', '2026', 'SEMA', 'https://drive.google.com/open?id=1ZHbJMkgq7HMcN1AONxxMb7SqJP2VIMqs'],
            ['11/26/2026 13:47:49', 'Sonya Putri ', '7242443007', '082360002508', 'Pendidikan Bisnis', 'FEB', '2026', 'SEMA', 'https://drive.google.com/open?id=OLD_PHOTO_ID'],
            ['11/26/2026 13:52:33', 'Sonya Putri Revisi ', '7242443007', '082360002508', 'S-1 Pendidikan Bisnis', 'FEB', '2026', 'SEMA', 'https://drive.google.com/open?id=NEW_PHOTO_ID'],
            ['11/26/2026 14:00:00', 'Calon SEMAF Kedokteran', '9251100001', '081200001111', 'Kedokteran', 'FK', '2026', 'SEMAF', 'https://drive.google.com/file/d/FK_DRIVE_ID/view?usp=sharing'],
            ['11/26/2026 14:10:00', 'Calon SEMAF FIKK', '6241100002', '081200002222', 'PJKR', 'FIKK', '2026', 'SEMAF', 'https://drive.google.com/open?id=FIKK_DRIVE_ID'],
            ['11/26/2026 14:20:00', 'Baris Invalid', '1234567890', '0812', 'Prodi', 'FIP', '2026', 'BPMF', ''],
        ], null, 'A1');

        $tmpPath = tempnam(sys_get_temp_dir(), 'pemira_import_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        try {
            $uploaded = new UploadedFile(
                $tmpPath,
                'calon-pemira-2026.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $this->actingAs($admin);

            $this->get(route('admin.candidates.import.index'))
                ->assertOk()
                ->assertSee('Import Data Calon dari Excel');

            $response = $this->post(route('admin.candidates.import.store'), [
                'election_schedule_id' => $schedule->id,
                'file' => $uploaded,
            ]);

            $response->assertRedirect(route('admin.candidates.import.index'))
                ->assertSessionHas('success')
                ->assertSessionHas('import_summary');

            $summary = session('import_summary');
            $this->assertSame(4, $summary['created']);
            $this->assertSame(2, $summary['sema']);
            $this->assertSame(2, $summary['semaf']);
            $this->assertSame(1, $summary['updated']);
            $this->assertSame(1, $summary['skipped']);

            // Verify trimmed name & direct Google Drive lh3 URL
            $andika = Candidate::query()->where('nim', '7243540005')->firstOrFail();
            $this->assertSame('Andika Sanjaya', $andika->name);
            $this->assertSame(CandidateModule::SEMA, $andika->module_type);
            $this->assertNull($andika->faculty_id);
            $this->assertSame('https://lh3.googleusercontent.com/d/1ZHbJMkgq7HMcN1AONxxMb7SqJP2VIMqs=w800', $andika->photoUrl());

            // Verify duplicate submission updated with latest row
            $sonya = Candidate::query()->where('nim', '7242443007')->firstOrFail();
            $this->assertSame('Sonya Putri Revisi', $sonya->name);
            $this->assertSame('https://lh3.googleusercontent.com/d/NEW_PHOTO_ID=w800', $sonya->photoUrl());

            // Verify SEMAF FK and FIKK faculty mapping
            $fk = Faculty::query()->where('code', 'FK')->firstOrFail();
            $fikk = Faculty::query()->where('code', 'FIKK')->firstOrFail();

            $fkCandidate = Candidate::query()->where('nim', '9251100001')->firstOrFail();
            $this->assertSame(CandidateModule::SEMAF, $fkCandidate->module_type);
            $this->assertSame($fk->id, $fkCandidate->faculty_id);
            $this->assertSame('https://lh3.googleusercontent.com/d/FK_DRIVE_ID=w800', $fkCandidate->photoUrl());

            $fikkCandidate = Candidate::query()->where('nim', '6241100002')->firstOrFail();
            $this->assertSame($fikk->id, $fikkCandidate->faculty_id);

            // Deleting a candidate with an external URL works cleanly
            $this->delete(route('admin.sema.destroy', $andika->id))
                ->assertRedirect(route('admin.sema.index'));
            $this->assertDatabaseMissing('candidates', ['id' => $andika->id]);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_non_admin_roles_cannot_access_candidate_import(): void
    {
        $pimpinan = User::factory()->pimpinan()->create();
        $mahasiswa = User::factory()->mahasiswa()->create();

        $this->actingAs($pimpinan);
        $this->get(route('admin.candidates.import.index'))->assertForbidden();
        $this->post(route('admin.candidates.import.store'), [])->assertForbidden();

        $this->actingAs($mahasiswa);
        $this->get(route('admin.candidates.import.index'))->assertForbidden();
        $this->post(route('admin.candidates.import.store'), [])->assertForbidden();
    }
}
