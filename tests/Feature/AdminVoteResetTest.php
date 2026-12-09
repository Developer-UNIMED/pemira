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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminVoteResetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Faculty $fmipa;

    private ElectionSchedule $schedule1;

    private ElectionSchedule $schedule2;

    private Candidate $sema1;

    private Candidate $semaf1;

    private Candidate $sema2;

    private User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create([
            'password' => Hash::make('AdminRahasia123!'),
        ]);

        $this->fmipa = Faculty::query()->create([
            'code' => 'FMIPA',
            'name' => 'FMIPA UNIMED',
            'nim_prefix' => '4',
        ]);

        $this->schedule1 = ElectionSchedule::query()->create([
            'title' => 'PEMIRA UNIMED 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        $this->schedule2 = ElectionSchedule::query()->create([
            'title' => 'PEMIRA UNIMED 2025',
            'start_at' => '2025-12-03 09:00:00',
            'end_at' => '2025-12-03 17:00:00',
            'is_active' => false,
        ]);

        $this->sema1 = Candidate::query()->create([
            'election_schedule_id' => $this->schedule1->id,
            'module_type' => CandidateModule::SEMA,
            'faculty_id' => null,
            'name' => 'Calon SEMA 1',
            'nim' => '4223250001',
        ]);

        $this->semaf1 = Candidate::query()->create([
            'election_schedule_id' => $this->schedule1->id,
            'module_type' => CandidateModule::SEMAF,
            'faculty_id' => $this->fmipa->id,
            'name' => 'Calon SEMAF 1',
            'nim' => '4223250002',
        ]);

        $this->sema2 = Candidate::query()->create([
            'election_schedule_id' => $this->schedule2->id,
            'module_type' => CandidateModule::SEMA,
            'faculty_id' => null,
            'name' => 'Calon SEMA Lama',
            'nim' => '4223250009',
        ]);

        $this->mahasiswa = User::factory()->mahasiswa($this->fmipa->id)->create([
            'kode_identitas' => '4223258888',
        ]);

        // Seed votes across schedule1 (SEMA + SEMAF) and schedule2 (SEMA)
        Vote::query()->create([
            'election_schedule_id' => $this->schedule1->id,
            'user_id' => $this->mahasiswa->id,
            'candidate_id' => $this->sema1->id,
            'module_type' => CandidateModule::SEMA,
            'voted_at' => now(),
        ]);

        Vote::query()->create([
            'election_schedule_id' => $this->schedule1->id,
            'user_id' => $this->mahasiswa->id,
            'candidate_id' => $this->semaf1->id,
            'module_type' => CandidateModule::SEMAF,
            'voted_at' => now(),
        ]);

        Vote::query()->create([
            'election_schedule_id' => $this->schedule2->id,
            'user_id' => $this->mahasiswa->id,
            'candidate_id' => $this->sema2->id,
            'module_type' => CandidateModule::SEMA,
            'voted_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_vote_reset_module_is_hidden_and_returns_404_by_default(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Reset Suara Voting');

        $this->actingAs($this->admin)
            ->get(route('admin.vote-reset.index'))
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->delete(route('admin.vote-reset.destroy'), [
                'election_schedule_id' => $this->schedule1->id,
                'scope' => 'all',
                'password' => 'AdminRahasia123!',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('votes', 3);
    }

    public function test_admin_can_view_vote_reset_page_with_schedule_stats(): void
    {
        config(['pemira.vote_reset_enabled' => true]);

        $this->actingAs($this->admin)
            ->get(route('admin.vote-reset.index'))
            ->assertOk()
            ->assertSee('Reset Suara Voting')
            ->assertSee('PEMIRA UNIMED 2026')
            ->assertSee('PEMIRA UNIMED 2025');
    }

    public function test_vote_reset_requires_valid_admin_password(): void
    {
        config(['pemira.vote_reset_enabled' => true]);

        $this->actingAs($this->admin)
            ->from(route('admin.vote-reset.index'))
            ->delete(route('admin.vote-reset.destroy'), [
                'election_schedule_id' => $this->schedule1->id,
                'scope' => 'all',
                'password' => 'PasswordSalah',
            ])
            ->assertRedirect(route('admin.vote-reset.index'))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('votes', 3);
    }

    public function test_admin_can_reset_only_sema_votes_for_selected_schedule(): void
    {
        config(['pemira.vote_reset_enabled' => true]);

        $this->actingAs($this->admin)
            ->delete(route('admin.vote-reset.destroy'), [
                'election_schedule_id' => $this->schedule1->id,
                'scope' => 'sema',
                'password' => 'AdminRahasia123!',
            ])
            ->assertRedirect(route('admin.vote-reset.index', ['schedule_id' => $this->schedule1->id]))
            ->assertSessionHas('success');

        // Schedule 1 SEMA deleted; Schedule 1 SEMAF & Schedule 2 SEMA untouched
        $this->assertDatabaseMissing('votes', [
            'election_schedule_id' => $this->schedule1->id,
            'module_type' => CandidateModule::SEMA->value,
        ]);
        $this->assertDatabaseHas('votes', [
            'election_schedule_id' => $this->schedule1->id,
            'module_type' => CandidateModule::SEMAF->value,
        ]);
        $this->assertDatabaseHas('votes', [
            'election_schedule_id' => $this->schedule2->id,
            'module_type' => CandidateModule::SEMA->value,
        ]);
        $this->assertDatabaseCount('candidates', 3);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_admin_can_reset_only_semaf_votes_for_selected_schedule(): void
    {
        config(['pemira.vote_reset_enabled' => true]);

        $this->actingAs($this->admin)
            ->delete(route('admin.vote-reset.destroy'), [
                'election_schedule_id' => $this->schedule1->id,
                'scope' => 'semaf',
                'password' => 'AdminRahasia123!',
            ])
            ->assertRedirect(route('admin.vote-reset.index', ['schedule_id' => $this->schedule1->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('votes', [
            'election_schedule_id' => $this->schedule1->id,
            'module_type' => CandidateModule::SEMA->value,
        ]);
        $this->assertDatabaseMissing('votes', [
            'election_schedule_id' => $this->schedule1->id,
            'module_type' => CandidateModule::SEMAF->value,
        ]);
        $this->assertDatabaseHas('votes', [
            'election_schedule_id' => $this->schedule2->id,
            'module_type' => CandidateModule::SEMA->value,
        ]);
    }

    public function test_admin_can_reset_all_votes_for_schedule_and_mahasiswa_can_vote_again(): void
    {
        config(['pemira.vote_reset_enabled' => true]);

        $this->actingAs($this->admin)
            ->delete(route('admin.vote-reset.destroy'), [
                'election_schedule_id' => $this->schedule1->id,
                'scope' => 'all',
                'password' => 'AdminRahasia123!',
            ])
            ->assertRedirect(route('admin.vote-reset.index', ['schedule_id' => $this->schedule1->id]))
            ->assertSessionHas('success');

        // Schedule 1 has 0 votes; Schedule 2 still has its 1 vote
        $this->assertDatabaseMissing('votes', ['election_schedule_id' => $this->schedule1->id]);
        $this->assertDatabaseHas('votes', ['election_schedule_id' => $this->schedule2->id]);

        // Mahasiswa can vote again for both SEMA and SEMAF on Schedule 1
        Carbon::setTestNow('2026-12-03 11:00:00');
        $this->actingAs($this->mahasiswa);

        $this->post(route('mahasiswa.sema.store'), ['candidate_id' => $this->sema1->id])
            ->assertRedirect(route('mahasiswa.sema.index'))
            ->assertSessionHas('success');

        $this->post(route('mahasiswa.semaf.store'), ['candidate_id' => $this->semaf1->id])
            ->assertRedirect(route('mahasiswa.semaf.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('votes', 3);
    }

    public function test_mahasiswa_cannot_access_or_execute_vote_reset(): void
    {
        config(['pemira.vote_reset_enabled' => true]);

        $this->actingAs($this->mahasiswa)
            ->get(route('admin.vote-reset.index'))
            ->assertForbidden();

        $this->actingAs($this->mahasiswa)
            ->delete(route('admin.vote-reset.destroy'), [
                'election_schedule_id' => $this->schedule1->id,
                'scope' => 'all',
                'password' => 'AdminRahasia123!',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('votes', 3);
    }
}
