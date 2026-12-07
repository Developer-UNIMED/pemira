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

class PimpinanResultTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_pimpinan_dashboard_shows_empty_state_when_no_voting_is_ongoing(): void
    {
        $pimpinan = User::factory()->pimpinan()->create();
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

        $this->actingAs($pimpinan);

        // Before start_at
        Carbon::setTestNow('2026-12-03 08:30:00');
        $this->get(route('pimpinan.results.index'))
            ->assertOk()
            ->assertSee('Belum Ada Voting yang Sedang Berlangsung')
            ->assertDontSee('Calon SEMA Tersembunyi');

        // After end_at
        Carbon::setTestNow('2026-12-03 18:00:00');
        $this->get(route('pimpinan.results.index'))
            ->assertOk()
            ->assertSee('Belum Ada Voting yang Sedang Berlangsung')
            ->assertDontSee('Calon SEMA Tersembunyi');

        // Inactive inside time window
        Carbon::setTestNow('2026-12-03 11:00:00');
        $schedule->update(['is_active' => false]);
        $this->get(route('pimpinan.results.index'))
            ->assertOk()
            ->assertSee('Belum Ada Voting yang Sedang Berlangsung')
            ->assertDontSee('Calon SEMA Tersembunyi');
    }

    public function test_pimpinan_dashboard_shows_ongoing_sema_and_semaf_cards_limited_to_5_candidates_with_faculty_tabs(): void
    {
        Carbon::setTestNow('2026-12-03 11:00:00');

        $pimpinan = User::factory()->pimpinan()->create();
        $fmipa = Faculty::query()->create(['code' => 'FMIPA', 'name' => 'FMIPA UNIMED', 'nim_prefix' => '4']);
        $ft = Faculty::query()->create(['code' => 'FT', 'name' => 'FT UNIMED', 'nim_prefix' => '5']);

        $schedule = ElectionSchedule::query()->create([
            'title' => 'PEMIRA UNIMED 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        // Create 7 SEMA candidates with descending votes (cand 1..5 should appear, 6..7 hidden on Dashboard)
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

        // Create 6 SEMAF candidates for FMIPA (cand 1..5 should appear, 6 hidden on Dashboard)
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

        $this->actingAs($pimpinan);

        $response = $this->get(route('pimpinan.results.index'));
        $response->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Hasil Voting')
            ->assertDontSee('Export CSV')
            ->assertDontSee('Cetak Laporan')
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

        $this->get('/pimpinan/results/export')->assertNotFound();
    }

    public function test_pimpinan_hasil_voting_displays_all_candidates_in_datatables_and_exports_multisheet_excel(): void
    {
        $pimpinan = User::factory()->pimpinan()->create();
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

        $this->actingAs($pimpinan);

        // Hasil SEMA shows ALL 7 candidates in DataTable
        $this->get(route('pimpinan.voting.sema'))
            ->assertOk()
            ->assertSee('tableHasilSema', false)
            ->assertSee('Export Excel (.xlsx)')
            ->assertSee('Calon SEMA 1')
            ->assertSee('Calon SEMA 7');

        // Hasil SEMAF shows ALL SEMAF candidates in DataTable and supports faculty filter
        $this->get(route('pimpinan.voting.semaf'))
            ->assertOk()
            ->assertSee('tableHasilSemaf', false)
            ->assertSee('Calon SEMAF FMIPA Utama')
            ->assertSee('Calon SEMAF FT Utama');

        $this->get(route('pimpinan.voting.semaf', ['faculty_id' => $fmipa->id]))
            ->assertOk()
            ->assertSee('Calon SEMAF FMIPA Utama')
            ->assertDontSee('Calon SEMAF FT Utama');

        // Export Excel (.xlsx) with sheets SEMA and SEMAF_{code}
        $exportResponse = $this->get(route('pimpinan.voting.export', ['schedule_id' => $schedule->id]));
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

    public function test_pimpinan_and_other_roles_respect_access_boundaries(): void
    {
        $pimpinan = User::factory()->pimpinan()->create();
        $admin = User::factory()->admin()->create();
        $mahasiswa = User::factory()->mahasiswa()->create();

        $this->actingAs($pimpinan);
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('admin.sema.index'))->assertForbidden();
        $this->post(route('admin.sema.store'), [])->assertForbidden();
        $this->get(route('mahasiswa.dashboard'))->assertForbidden();
        $this->post(route('mahasiswa.sema.store'), [])->assertForbidden();

        $this->actingAs($admin);
        $this->get(route('pimpinan.voting.sema'))->assertForbidden();
        $this->get(route('pimpinan.voting.semaf'))->assertForbidden();
        $this->get(route('pimpinan.voting.export'))->assertForbidden();

        $this->actingAs($mahasiswa);
        $this->get(route('pimpinan.voting.sema'))->assertForbidden();
        $this->get(route('pimpinan.voting.semaf'))->assertForbidden();
        $this->get(route('pimpinan.voting.export'))->assertForbidden();
    }
}
