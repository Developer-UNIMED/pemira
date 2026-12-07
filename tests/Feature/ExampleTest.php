<?php

namespace Tests\Feature;

use App\Models\ElectionSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_landing_page_is_accessible_and_explains_sema_and_semaf(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('SEMA')
            ->assertSee('SEMAF')
            ->assertSee('Login Mahasiswa')
            ->assertDontSee('administrator');
    }

    public function test_landing_page_uses_cache_with_zero_sql_queries_on_warm_hit_and_auto_invalidates(): void
    {
        $admin = User::factory()->admin()->create();
        $schedule = ElectionSchedule::query()->create([
            'title' => 'PEMIRA UNIMED 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        // Warm cache before voting starts
        Carbon::setTestNow('2026-12-03 08:59:59');
        $this->get('/')
            ->assertOk()
            ->assertSee('Segera Dibuka');

        // Second request at exact start time must execute 0 SQL queries AND reflect 'Voting Dibuka' immediately
        Carbon::setTestNow('2026-12-03 09:00:00');
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get('/')
            ->assertOk()
            ->assertSee('Voting Dibuka');

        $this->assertCount(0, DB::getQueryLog());
        DB::disableQueryLog();

        // Admin adding a SEMA candidate invalidates landing cache
        $this->actingAs($admin)->post(route('admin.sema.store'), [
            'election_schedule_id' => $schedule->id,
            'name' => 'Calon Cache Test',
            'nim' => '4223259999',
        ])->assertRedirect(route('admin.sema.index'));

        $this->get('/')
            ->assertOk()
            ->assertViewHas('semaCount', 1);
    }

    public function test_landing_page_cache_survives_serialized_database_cache_store_in_laravel_13(): void
    {
        config(['cache.default' => 'database']);

        ElectionSchedule::query()->create([
            'title' => 'PEMIRA SERIALIZED TEST',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);

        Carbon::setTestNow('2026-12-03 10:00:00');

        // First hit writes serialized array to database cache
        $this->get('/')
            ->assertOk()
            ->assertSee('PEMIRA SERIALIZED TEST')
            ->assertSee('Voting Dibuka');

        // Second hit unserializes from database cache (must NOT produce __PHP_Incomplete_Class)
        $this->get('/')
            ->assertOk()
            ->assertSee('PEMIRA SERIALIZED TEST')
            ->assertSee('Voting Dibuka');
    }
}
