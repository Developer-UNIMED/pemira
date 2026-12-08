<?php

namespace Tests\Feature;

use App\Enums\CandidateModule;
use App\Models\Candidate;
use App\Models\ElectionSchedule;
use App\Models\Faculty;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AdminVotingResultTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_admin_dashboard_shows_empty_ongoing_state_when_no_voting_is_open(): void
    {
        $admin = User::factory()->admin()->create();
        $schedule = ElectionSchedule::query()->create([
            'title' => 'PEMIRA UNIMED 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        Candidate::query()->create([
            'election_schedule_id' => $schedule->id,
            'module_type' => CandidateModule::SEMA,
            'name' => 'Calon SEMA Tersembunyi',
            'nim' => '4223250001',
        ]);

        $this->actingAs($admin);

        Carbon::setTestNow('2026-12-03 08:30:00');
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Belum Ada Voting yang Sedang Berlangsung')
            ->assertDontSee('Calon SEMA Tersembunyi');
    }

    public function test_admin_dashboard_merges_ongoing_top_5_sema_and_semaf_cards_with_faculty_tabs(): void
    {
        Carbon::setTestNow('2026-12-03 11:00:00');

        $admin = User::factory()->admin()->create();
        $fmipa = Faculty::query()->create(['code' => 'FMIPA', 'name' => 'FMIPA UNIMED', 'nim_prefix' => '4']);
        $ft = Faculty::query()->create(['code' => 'FT', 'name' => 'FT UNIMED', 'nim_prefix' => '5']);

        $schedule = ElectionSchedule::query()->create([
            'title' => 'PEMIRA UNIMED 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 7; $i++) {
            $candidate = Candidate::query()->create([
                'election_schedule_id' => $schedule->id,
                'module_type' => CandidateModule::SEMA,
                'name' => "Kandidat SEMA {$i}",
                'nim' => '422325000'.$i,
            ]);

            $voteCount = 8 - $i;
            for ($v = 0; $v < $voteCount; $v++) {
                $voter = User::factory()->mahasiswa($fmipa->id)->create();
                Vote::query()->create([
                    'election_schedule_id' => $schedule->id,
                    'user_id' => $voter->id,
                    'candidate_id' => $candidate->id,
                    'module_type' => CandidateModule::SEMA,
                    'voted_at' => now(),
                ]);
            }
        }

        for ($i = 1; $i <= 6; $i++) {
            $candidate = Candidate::query()->create([
                'election_schedule_id' => $schedule->id,
                'module_type' => CandidateModule::SEMAF,
                'faculty_id' => $fmipa->id,
                'name' => "Kandidat SEMAF FMIPA {$i}",
                'nim' => '423325000'.$i,
            ]);

            $voteCount = 7 - $i;
            for ($v = 0; $v < $voteCount; $v++) {
                $voter = User::factory()->mahasiswa($fmipa->id)->create();
                Vote::query()->create([
                    'election_schedule_id' => $schedule->id,
                    'user_id' => $voter->id,
                    'candidate_id' => $candidate->id,
                    'module_type' => CandidateModule::SEMAF,
                    'voted_at' => now(),
                ]);
            }
        }

        Candidate::query()->create([
            'election_schedule_id' => $schedule->id,
            'module_type' => CandidateModule::SEMAF,
            'faculty_id' => $ft->id,
            'name' => 'Kandidat SEMAF FT 1',
            'nim' => '5233250001',
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Hasil Voting')
            ->assertSee('Hasil SEMA')
            ->assertSee('Hasil SEMAF')
            ->assertSee('faculty-tab-'.$fmipa->id, false)
            ->assertSee('faculty-tab-'.$ft->id, false)
            ->assertSee('Kandidat SEMA 1')
            ->assertSee('Kandidat SEMA 5')
            ->assertDontSee('Kandidat SEMA 6')
            ->assertDontSee('Kandidat SEMA 7')
            ->assertSee('Kandidat SEMAF FMIPA 1')
            ->assertSee('Kandidat SEMAF FMIPA 5')
            ->assertDontSee('Kandidat SEMAF FMIPA 6')
            ->assertSee('Kandidat SEMAF FT 1');

        // Legacy pimpinan routes are removed
        $this->get('/pimpinan/results')->assertNotFound();
    }

    public function test_admin_hasil_voting_displays_all_candidates_in_datatables_and_exports_multisheet_excel(): void
    {
        $admin = User::factory()->admin()->create();
        $fmipa = Faculty::query()->create(['code' => 'FMIPA', 'name' => 'Fakultas MIPA', 'nim_prefix' => '4']);
        $ft = Faculty::query()->create(['code' => 'FT', 'name' => 'Fakultas Teknik', 'nim_prefix' => '5']);

        $schedule = ElectionSchedule::query()->create([
            'title' => 'PEMIRA UNIMED 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 7; $i++) {
            $candidate = Candidate::query()->create([
                'election_schedule_id' => $schedule->id,
                'module_type' => CandidateModule::SEMA,
                'name' => "Calon SEMA {$i}",
                'nim' => '422325010'.$i,
            ]);

            if ($i === 1) {
                $voter = User::factory()->mahasiswa($fmipa->id)->create();
                Vote::query()->create([
                    'election_schedule_id' => $schedule->id,
                    'user_id' => $voter->id,
                    'candidate_id' => $candidate->id,
                    'module_type' => CandidateModule::SEMA,
                    'voted_at' => now(),
                ]);
            }
        }

        $semafFmipa = Candidate::query()->create([
            'election_schedule_id' => $schedule->id,
            'module_type' => CandidateModule::SEMAF,
            'faculty_id' => $fmipa->id,
            'name' => 'Calon SEMAF FMIPA Utama',
            'nim' => '4233250201',
        ]);

        $semafFt = Candidate::query()->create([
            'election_schedule_id' => $schedule->id,
            'module_type' => CandidateModule::SEMAF,
            'faculty_id' => $ft->id,
            'name' => 'Calon SEMAF FT Utama',
            'nim' => '5233250202',
        ]);

        $voterFmipa = User::factory()->mahasiswa($fmipa->id)->create();
        Vote::query()->create([
            'election_schedule_id' => $schedule->id,
            'user_id' => $voterFmipa->id,
            'candidate_id' => $semafFmipa->id,
            'module_type' => CandidateModule::SEMAF,
            'voted_at' => now(),
        ]);

        $voterFt = User::factory()->mahasiswa($ft->id)->create();
        Vote::query()->create([
            'election_schedule_id' => $schedule->id,
            'user_id' => $voterFt->id,
            'candidate_id' => $semafFt->id,
            'module_type' => CandidateModule::SEMAF,
            'voted_at' => now(),
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.voting.sema'))
            ->assertOk()
            ->assertSee('tableHasilSema', false)
            ->assertSee('Export Excel (.xlsx)')
            ->assertSee('Calon SEMA 1')
            ->assertSee('Calon SEMA 7');

        $this->get(route('admin.voting.semaf'))
            ->assertOk()
            ->assertSee('tableHasilSemaf', false)
            ->assertSee('Calon SEMAF FMIPA Utama')
            ->assertSee('Calon SEMAF FT Utama');

        $this->get(route('admin.voting.semaf', ['faculty_id' => $fmipa->id]))
            ->assertOk()
            ->assertSee('Calon SEMAF FMIPA Utama')
            ->assertDontSee('Calon SEMAF FT Utama');

        $exportResponse = $this->get(route('admin.voting.export', ['schedule_id' => $schedule->id]));
        $exportResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $exportResponse->headers->get('Content-Type')
        );

        $binary = $exportResponse->streamedContent();
        $tmpFile = tempnam(sys_get_temp_dir(), 'pemira_xlsx_');
        $this->assertNotFalse($tmpFile);
        file_put_contents($tmpFile, $binary);

        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $sheetNames = $spreadsheet->getSheetNames();

            $this->assertContains('SEMA', $sheetNames);
            $this->assertContains('SEMAF_FMIPA', $sheetNames);
            $this->assertContains('SEMAF_FT', $sheetNames);

            $semaSheet = $spreadsheet->getSheetByName('SEMA');
            $this->assertNotNull($semaSheet);
            $this->assertSame('Calon SEMA 1', $semaSheet->getCell('B5')->getValue());
            $this->assertEquals(1, $semaSheet->getCell('D5')->getValue());

            $fmipaSheet = $spreadsheet->getSheetByName('SEMAF_FMIPA');
            $this->assertNotNull($fmipaSheet);
            $this->assertSame('Calon SEMAF FMIPA Utama', $fmipaSheet->getCell('B5')->getValue());
            $this->assertEquals(1, $fmipaSheet->getCell('D5')->getValue());

            $ftSheet = $spreadsheet->getSheetByName('SEMAF_FT');
            $this->assertNotNull($ftSheet);
            $this->assertSame('Calon SEMAF FT Utama', $ftSheet->getCell('B5')->getValue());
            $this->assertEquals(1, $ftSheet->getCell('D5')->getValue());
        } finally {
            @unlink($tmpFile);
        }
    }

    public function test_admin_hasil_sema_can_be_filtered_by_faculty_nim_prefix(): void
    {
        $admin = User::factory()->admin()->create();
        $fmipa = Faculty::query()->create(['code' => 'FMIPA', 'name' => 'Fakultas MIPA', 'nim_prefix' => '4']);
        $ft = Faculty::query()->create(['code' => 'FT', 'name' => 'Fakultas Teknik', 'nim_prefix' => '5']);
        $unprefixed = Faculty::query()->create(['code' => 'PASCA', 'name' => 'Pascasarjana', 'nim_prefix' => null]);

        $schedule = ElectionSchedule::query()->create([
            'title' => 'PEMIRA UNIMED 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        $semaFmipa = Candidate::query()->create([
            'election_schedule_id' => $schedule->id,
            'module_type' => CandidateModule::SEMA,
            'faculty_id' => null,
            'name' => 'Calon SEMA FMIPA',
            'nim' => '4223250001',
        ]);

        $semaFt = Candidate::query()->create([
            'election_schedule_id' => $schedule->id,
            'module_type' => CandidateModule::SEMA,
            'faculty_id' => null,
            'name' => 'Calon SEMA FT',
            'nim' => '5223250002',
        ]);

        $voter1 = User::factory()->mahasiswa($fmipa->id)->create();
        $voter2 = User::factory()->mahasiswa($ft->id)->create();

        Vote::query()->create([
            'election_schedule_id' => $schedule->id,
            'user_id' => $voter1->id,
            'candidate_id' => $semaFmipa->id,
            'module_type' => CandidateModule::SEMA,
            'voted_at' => now(),
        ]);

        Vote::query()->create([
            'election_schedule_id' => $schedule->id,
            'user_id' => $voter2->id,
            'candidate_id' => $semaFt->id,
            'module_type' => CandidateModule::SEMA,
            'voted_at' => now(),
        ]);

        $this->actingAs($admin);

        // Unfiltered shows both faculties and total 2 votes
        $this->get(route('admin.voting.sema', ['schedule_id' => $schedule->id]))
            ->assertOk()
            ->assertSee('Calon SEMA FMIPA')
            ->assertSee('Calon SEMA FT')
            ->assertSee('FMIPA')
            ->assertSee('FT')
            ->assertViewHas('total_votes', 2);

        // Filter FMIPA shows only FMIPA candidate and total 1 vote
        $this->get(route('admin.voting.sema', ['schedule_id' => $schedule->id, 'faculty_id' => $fmipa->id]))
            ->assertOk()
            ->assertSee('Calon SEMA FMIPA')
            ->assertDontSee('Calon SEMA FT')
            ->assertViewHas('total_votes', 1);

        // Filter FT shows only FT candidate and total 1 vote
        $this->get(route('admin.voting.sema', ['schedule_id' => $schedule->id, 'faculty_id' => $ft->id]))
            ->assertOk()
            ->assertSee('Calon SEMA FT')
            ->assertDontSee('Calon SEMA FMIPA')
            ->assertViewHas('total_votes', 1);

        // Filter faculty without nim_prefix returns empty result
        $this->get(route('admin.voting.sema', ['schedule_id' => $schedule->id, 'faculty_id' => $unprefixed->id]))
            ->assertOk()
            ->assertDontSee('Calon SEMA FMIPA')
            ->assertDontSee('Calon SEMA FT')
            ->assertViewHas('total_votes', 0);
    }

    public function test_mahasiswa_is_blocked_from_admin_hasil_voting_routes(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();

        $this->actingAs($mahasiswa);
        $this->get(route('admin.voting.sema'))->assertForbidden();
        $this->get(route('admin.voting.semaf'))->assertForbidden();
        $this->get(route('admin.voting.export'))->assertForbidden();
    }
}
