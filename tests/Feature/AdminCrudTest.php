<?php

namespace Tests\Feature;

use App\Enums\CandidateModule;
use App\Models\Candidate;
use App\Models\ElectionSchedule;
use App\Models\Faculty;
use App\Models\User;
use App\Models\Vote;
use App\Support\AvatarGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_sema_candidates_with_photo_and_unique_nim(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $schedule = ElectionSchedule::query()->create([
            'title' => 'PEMIRA 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        // Create
        $photo = UploadedFile::fake()->image('sema1.jpg', 300, 300);
        $this->post(route('admin.sema.store'), [
            'election_schedule_id' => $schedule->id,
            'name' => 'Calon SEMA Satu',
            'nim' => '4223250001',
            'photo' => $photo,
        ])->assertRedirect(route('admin.sema.index'));

        $candidate = Candidate::query()->where('module_type', CandidateModule::SEMA->value)->firstOrFail();
        $this->assertNull($candidate->faculty_id);
        $this->assertNotNull($candidate->photo_path);
        Storage::disk('public')->assertExists($candidate->photo_path);

        // Duplicate NIM in same schedule & module rejected
        $this->from(route('admin.sema.create'))->post(route('admin.sema.store'), [
            'election_schedule_id' => $schedule->id,
            'name' => 'Calon SEMA Duplikat',
            'nim' => '4223250001',
        ])->assertSessionHasErrors('nim');

        // Update
        $this->put(route('admin.sema.update', $candidate->id), [
            'election_schedule_id' => $schedule->id,
            'name' => 'Calon SEMA Updated',
            'nim' => '4223250099',
        ])->assertRedirect(route('admin.sema.index'));

        $this->assertDatabaseHas('candidates', [
            'id' => $candidate->id,
            'name' => 'Calon SEMA Updated',
            'nim' => '4223250099',
        ]);

        // Delete
        $this->delete(route('admin.sema.destroy', $candidate->id))
            ->assertRedirect(route('admin.sema.index'));
        $this->assertDatabaseMissing('candidates', ['id' => $candidate->id]);
    }

    public function test_admin_can_crud_semaf_candidates_scoped_by_faculty(): void
    {
        $admin = User::factory()->admin()->create();
        $fmipa = Faculty::query()->create(['code' => 'FMIPA', 'name' => 'FMIPA UNIMED', 'nim_prefix' => '4']);
        $ft = Faculty::query()->create(['code' => 'FT', 'name' => 'FT UNIMED', 'nim_prefix' => '5']);
        $schedule = ElectionSchedule::query()->create([
            'title' => 'PEMIRA 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        // Faculty is required for SEMAF
        $this->from(route('admin.semaf.create'))->post(route('admin.semaf.store'), [
            'election_schedule_id' => $schedule->id,
            'name' => 'Tanpa Fakultas',
            'nim' => '4223250010',
        ])->assertSessionHasErrors('faculty_id');

        // Create for FMIPA
        $this->post(route('admin.semaf.store'), [
            'election_schedule_id' => $schedule->id,
            'faculty_id' => $fmipa->id,
            'name' => 'SEMAF FMIPA 1',
            'nim' => '4223250010',
        ])->assertRedirect(route('admin.semaf.index'));

        // Create for FT with different NIM
        $this->post(route('admin.semaf.store'), [
            'election_schedule_id' => $schedule->id,
            'faculty_id' => $ft->id,
            'name' => 'SEMAF FT 1',
            'nim' => '5223250010',
        ])->assertRedirect(route('admin.semaf.index'));

        // Duplicate NIM in SEMAF rejected
        $this->from(route('admin.semaf.create'))->post(route('admin.semaf.store'), [
            'election_schedule_id' => $schedule->id,
            'faculty_id' => $fmipa->id,
            'name' => 'SEMAF FMIPA Duplikat',
            'nim' => '4223250010',
        ])->assertSessionHasErrors('nim');
    }

    public function test_schedule_module_is_hidden_and_returns_404_by_default(): void
    {
        $admin = User::factory()->admin()->create();
        $schedule = ElectionSchedule::query()->create([
            'title' => 'Jadwal Terkunci',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Jadwal Voting')
            ->assertDontSee('Atur Jadwal');

        $this->get(route('admin.schedules.index'))->assertNotFound();
        $this->get(route('admin.schedules.create'))->assertNotFound();
        $this->post(route('admin.schedules.store'), [
            'title' => 'Jadwal Ilegal',
            'start_at' => '2026-12-04 09:00:00',
            'end_at' => '2026-12-04 17:00:00',
            'is_active' => 1,
        ])->assertNotFound();
        $this->get(route('admin.schedules.edit', $schedule->id))->assertNotFound();
        $this->put(route('admin.schedules.update', $schedule->id), [
            'title' => 'Jadwal Diubah Ilegal',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 23:00:00',
            'is_active' => 1,
        ])->assertNotFound();
        $this->patch(route('admin.schedules.activate', $schedule->id))->assertNotFound();
        $this->delete(route('admin.schedules.destroy', $schedule->id))->assertNotFound();

        $this->assertDatabaseHas('election_schedules', [
            'id' => $schedule->id,
            'title' => 'Jadwal Terkunci',
        ]);
    }

    public function test_admin_can_manage_global_schedules_with_single_active_enforcement(): void
    {
        config(['pemira.schedule_menu_enabled' => true]);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post(route('admin.schedules.store'), [
            'title' => 'Jadwal Pertama',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => 1,
        ])->assertRedirect(route('admin.schedules.index'));

        $this->post(route('admin.schedules.store'), [
            'title' => 'Jadwal Kedua',
            'start_at' => '2026-12-04 09:00:00',
            'end_at' => '2026-12-04 17:00:00',
            'is_active' => 1,
        ])->assertRedirect(route('admin.schedules.index'));

        $first = ElectionSchedule::query()->where('title', 'Jadwal Pertama')->firstOrFail();
        $second = ElectionSchedule::query()->where('title', 'Jadwal Kedua')->firstOrFail();

        $this->assertFalse($first->is_active);
        $this->assertTrue($second->is_active);

        $this->patch(route('admin.schedules.activate', $first->id))
            ->assertRedirect(route('admin.schedules.index'));

        $this->assertTrue($first->refresh()->is_active);
        $this->assertFalse($second->refresh()->is_active);
    }

    public function test_admin_can_delete_candidate_that_already_has_votes_and_ui_shows_second_confirmation_flag(): void
    {
        $admin = User::factory()->admin()->create();
        $mahasiswa = User::factory()->mahasiswa()->create();
        $schedule = ElectionSchedule::query()->create([
            'title' => 'PEMIRA 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        $candidate = Candidate::query()->create([
            'election_schedule_id' => $schedule->id,
            'module_type' => CandidateModule::SEMA,
            'name' => 'Calon Berisi Suara',
            'nim' => '4223250055',
        ]);

        Vote::query()->create([
            'election_schedule_id' => $schedule->id,
            'user_id' => $mahasiswa->id,
            'candidate_id' => $candidate->id,
            'module_type' => CandidateModule::SEMA,
            'voted_at' => now(),
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.sema.index'))
            ->assertOk()
            ->assertSee('Calon yang ingin anda hapus sudah memiliki suara, yakin ingin dihapus?')
            ->assertSee("confirmDelete('delete-sema-table-{$candidate->id}',", false)
            ->assertSee(', true)', false);

        $this->delete(route('admin.sema.destroy', $candidate->id))
            ->assertRedirect(route('admin.sema.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('candidates', ['id' => $candidate->id]);
        $this->assertDatabaseMissing('votes', ['candidate_id' => $candidate->id]);
    }

    public function test_admin_sema_and_semaf_pages_render_table_and_grid_views_with_local_avatars(): void
    {
        $admin = User::factory()->admin()->create();
        $fmipa = Faculty::query()->create(['code' => 'FMIPA', 'name' => 'FMIPA UNIMED', 'nim_prefix' => '4']);
        $schedule = ElectionSchedule::query()->create([
            'title' => 'PEMIRA 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        $sema = Candidate::query()->create([
            'election_schedule_id' => $schedule->id,
            'module_type' => CandidateModule::SEMA,
            'name' => 'Rizky Pratama',
            'nim' => '4223250001',
        ]);

        $semaf = Candidate::query()->create([
            'election_schedule_id' => $schedule->id,
            'module_type' => CandidateModule::SEMAF,
            'faculty_id' => $fmipa->id,
            'name' => 'Andi Wijaya',
            'nim' => '4233250002',
        ]);

        $svg = AvatarGenerator::svg($sema->name, $sema->id);
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('RP', $svg);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $sema->photoUrl());
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $semaf->photoUrl());

        $this->actingAs($admin);

        $this->get(route('admin.sema.index'))
            ->assertOk()
            ->assertSee('btn-view-table-sema', false)
            ->assertSee('btn-view-grid-sema', false)
            ->assertSee('view-table-sema', false)
            ->assertSee('view-grid-sema', false)
            ->assertSee('RIZKY PRATAMA');

        $this->get(route('admin.semaf.index'))
            ->assertOk()
            ->assertSee('btn-view-table-semaf', false)
            ->assertSee('btn-view-grid-semaf', false)
            ->assertSee('view-table-semaf', false)
            ->assertSee('view-grid-semaf', false)
            ->assertSee('ANDI WIJAYA');
    }

    public function test_admin_can_filter_sema_candidates_by_faculty_nim_prefix(): void
    {
        $admin = User::factory()->admin()->create();
        $fmipa = Faculty::query()->create(['code' => 'FMIPA', 'name' => 'FMIPA UNIMED', 'nim_prefix' => '4']);
        $ft = Faculty::query()->create(['code' => 'FT', 'name' => 'FT UNIMED', 'nim_prefix' => '5']);
        $unprefixed = Faculty::query()->create(['code' => 'PASCA', 'name' => 'Pascasarjana', 'nim_prefix' => null]);

        $schedule = ElectionSchedule::query()->create([
            'title' => 'PEMIRA 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        Candidate::query()->create([
            'election_schedule_id' => $schedule->id,
            'module_type' => CandidateModule::SEMA,
            'faculty_id' => null,
            'name' => 'Calon SEMA FMIPA',
            'nim' => '4223250001',
        ]);

        Candidate::query()->create([
            'election_schedule_id' => $schedule->id,
            'module_type' => CandidateModule::SEMA,
            'faculty_id' => null,
            'name' => 'Calon SEMA FT',
            'nim' => '5223250002',
        ]);

        $this->actingAs($admin);

        // No faculty filter: shows all SEMA candidates with resolved faculty labels
        $this->get(route('admin.sema.index', ['schedule_id' => $schedule->id]))
            ->assertOk()
            ->assertSee('CALON SEMA FMIPA')
            ->assertSee('CALON SEMA FT')
            ->assertSee('FMIPA')
            ->assertSee('FT');

        // Filter by FMIPA
        $this->get(route('admin.sema.index', ['schedule_id' => $schedule->id, 'faculty_id' => $fmipa->id]))
            ->assertOk()
            ->assertSee('CALON SEMA FMIPA')
            ->assertDontSee('CALON SEMA FT');

        // Filter by FT
        $this->get(route('admin.sema.index', ['schedule_id' => $schedule->id, 'faculty_id' => $ft->id]))
            ->assertOk()
            ->assertSee('CALON SEMA FT')
            ->assertDontSee('CALON SEMA FMIPA');

        // Filter by faculty without nim_prefix returns empty list
        $this->get(route('admin.sema.index', ['schedule_id' => $schedule->id, 'faculty_id' => $unprefixed->id]))
            ->assertOk()
            ->assertDontSee('CALON SEMA FMIPA')
            ->assertDontSee('CALON SEMA FT');
    }
}
