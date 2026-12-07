<?php

namespace Tests\Feature;

use App\Enums\CandidateModule;
use App\Models\Candidate;
use App\Models\ElectionSchedule;
use App\Models\Faculty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MahasiswaVotingTest extends TestCase
{
    use RefreshDatabase;

    private Faculty $fmipa;

    private Faculty $ft;

    private ElectionSchedule $schedule;

    private Candidate $semaCandidate1;

    private Candidate $semaFtCandidate;

    private Candidate $semafFmipaCandidate;

    private Candidate $semafFtCandidate;

    private User $mahasiswaFmipa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fmipa = Faculty::query()->create(['code' => 'FMIPA', 'name' => 'FMIPA UNIMED', 'nim_prefix' => '4']);
        $this->ft = Faculty::query()->create(['code' => 'FT', 'name' => 'FT UNIMED', 'nim_prefix' => '5']);

        $this->schedule = ElectionSchedule::query()->create([
            'title' => 'PEMIRA UNIMED 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        $this->semaCandidate1 = Candidate::query()->create([
            'election_schedule_id' => $this->schedule->id,
            'module_type' => CandidateModule::SEMA,
            'faculty_id' => null,
            'name' => 'Calon SEMA FMIPA',
            'nim' => '4223250001',
        ]);

        $this->semaFtCandidate = Candidate::query()->create([
            'election_schedule_id' => $this->schedule->id,
            'module_type' => CandidateModule::SEMA,
            'faculty_id' => null,
            'name' => 'Calon SEMA FT Rahasia',
            'nim' => '5223250004',
        ]);

        $this->semafFmipaCandidate = Candidate::query()->create([
            'election_schedule_id' => $this->schedule->id,
            'module_type' => CandidateModule::SEMAF,
            'faculty_id' => $this->fmipa->id,
            'name' => 'Calon SEMAF FMIPA',
            'nim' => '4223250002',
        ]);

        $this->semafFtCandidate = Candidate::query()->create([
            'election_schedule_id' => $this->schedule->id,
            'module_type' => CandidateModule::SEMAF,
            'faculty_id' => $this->ft->id,
            'name' => 'Calon SEMAF FT Rahasia',
            'nim' => '5223250003',
        ]);

        $this->mahasiswaFmipa = User::factory()->mahasiswa($this->fmipa->id)->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_mahasiswa_only_sees_sema_and_semaf_candidates_from_their_own_faculty(): void
    {
        Carbon::setTestNow('2026-12-03 10:00:00');
        $this->actingAs($this->mahasiswaFmipa);

        $this->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary): bool => $summary['semaCount'] === 1 && $summary['semafCount'] === 1);

        $this->get(route('mahasiswa.sema.index'))
            ->assertOk()
            ->assertSee('CALON SEMA FMIPA')
            ->assertDontSee('CALON SEMA FT RAHASIA');

        $this->get(route('mahasiswa.semaf.index'))
            ->assertOk()
            ->assertSee('CALON SEMAF FMIPA')
            ->assertDontSee('CALON SEMAF FT RAHASIA');
    }

    public function test_mahasiswa_sema_falls_back_to_kode_identitas_nim_prefix_when_faculty_is_not_mapped(): void
    {
        Carbon::setTestNow('2026-12-03 10:00:00');

        $mahasiswaFtUnmapped = User::factory()->mahasiswa(null)->create([
            'kode_identitas' => '5223259999',
        ]);

        $this->actingAs($mahasiswaFtUnmapped)
            ->get(route('mahasiswa.sema.index'))
            ->assertOk()
            ->assertSee('CALON SEMA FT RAHASIA')
            ->assertDontSee('CALON SEMA FMIPA');
    }

    public function test_voting_is_rejected_outside_schedule_window(): void
    {
        $this->actingAs($this->mahasiswaFmipa);

        // Before start_at
        Carbon::setTestNow('2026-12-03 08:59:59');
        $this->from(route('mahasiswa.sema.index'))
            ->post(route('mahasiswa.sema.store'), ['candidate_id' => $this->semaCandidate1->id])
            ->assertRedirect(route('mahasiswa.sema.index'))
            ->assertSessionHas('error');

        // After end_at
        Carbon::setTestNow('2026-12-03 17:00:01');
        $this->from(route('mahasiswa.sema.index'))
            ->post(route('mahasiswa.sema.store'), ['candidate_id' => $this->semaCandidate1->id])
            ->assertRedirect(route('mahasiswa.sema.index'))
            ->assertSessionHas('error');

        // Inactive schedule inside time window
        Carbon::setTestNow('2026-12-03 12:00:00');
        $this->schedule->update(['is_active' => false]);
        $this->from(route('mahasiswa.sema.index'))
            ->post(route('mahasiswa.sema.store'), ['candidate_id' => $this->semaCandidate1->id])
            ->assertRedirect(route('mahasiswa.sema.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_mahasiswa_can_vote_once_per_module_during_active_window(): void
    {
        Carbon::setTestNow('2026-12-03 11:30:00');
        $this->actingAs($this->mahasiswaFmipa);

        // First SEMA vote succeeds
        $this->post(route('mahasiswa.sema.store'), ['candidate_id' => $this->semaCandidate1->id])
            ->assertRedirect(route('mahasiswa.sema.index'))
            ->assertSessionHas('success');

        // Second SEMA vote rejected
        $this->post(route('mahasiswa.sema.store'), ['candidate_id' => $this->semaCandidate1->id])
            ->assertRedirect(route('mahasiswa.sema.index'))
            ->assertSessionHas('error');

        // First SEMAF vote still succeeds
        $this->post(route('mahasiswa.semaf.store'), ['candidate_id' => $this->semafFmipaCandidate->id])
            ->assertRedirect(route('mahasiswa.semaf.index'))
            ->assertSessionHas('success');

        // Second SEMAF vote rejected
        $this->post(route('mahasiswa.semaf.store'), ['candidate_id' => $this->semafFmipaCandidate->id])
            ->assertRedirect(route('mahasiswa.semaf.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('votes', 2);
    }

    public function test_mahasiswa_cannot_vote_for_another_facultys_sema_or_semaf_candidate(): void
    {
        Carbon::setTestNow('2026-12-03 11:30:00');
        $this->actingAs($this->mahasiswaFmipa);

        $this->post(route('mahasiswa.sema.store'), ['candidate_id' => $this->semaFtCandidate->id])
            ->assertRedirect(route('mahasiswa.sema.index'))
            ->assertSessionHas('error');

        $this->post(route('mahasiswa.semaf.store'), ['candidate_id' => $this->semafFtCandidate->id])
            ->assertRedirect(route('mahasiswa.semaf.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('votes', 0);
    }
}
