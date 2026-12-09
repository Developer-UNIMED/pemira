<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ElectionSchedule;
use App\Models\Faculty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteTwoUser;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createOpenSchedule(): ElectionSchedule
    {
        Carbon::setTestNow('2026-12-03 10:00:00');

        return ElectionSchedule::query()->create([
            'title' => 'PEMIRA UNIMED 2026',
            'start_at' => '2026-12-03 09:00:00',
            'end_at' => '2026-12-03 17:00:00',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_login_via_administrator_route_without_sweetalert_flash(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@unimed.ac.id',
            'password' => Hash::make('secret123'),
        ]);

        $this->get(route('administrator.login'))->assertOk();

        $response = $this->post(route('administrator.authenticate'), [
            'email' => 'admin@unimed.ac.id',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionMissing('success');
        $this->assertAuthenticatedAs($admin);

        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('mahasiswa.dashboard'))->assertForbidden();

        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(route('administrator.login'));
        $logoutResponse->assertSessionMissing('success');
        $this->assertGuest();
    }

    public function test_student_login_page_hides_administrator_login_form(): void
    {
        $this->createOpenSchedule();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Login Mahasiswa (SSO UNIMED)')
            ->assertDontSee('Keycloak')
            ->assertDontSee('administrator');
    }

    public function test_mahasiswa_cannot_login_via_administrator_login_form(): void
    {
        User::factory()->create([
            'email' => 'mhs@mhs.unimed.ac.id',
            'password' => Hash::make('secret123'),
            'role' => UserRole::MAHASISWA,
        ]);

        $response = $this->from(route('administrator.login'))->post(route('administrator.authenticate'), [
            'email' => 'mhs@mhs.unimed.ac.id',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('administrator.login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_appropriate_login_portal(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('administrator.login'));
        $this->get(route('mahasiswa.dashboard'))->assertRedirect(route('login'));
    }

    public function test_mahasiswa_can_login_via_keycloak_sso_without_sweetalert_flash(): void
    {
        $this->createOpenSchedule();

        $fmipa = Faculty::query()->create([
            'code' => 'FMIPA',
            'name' => 'Fakultas Matematika dan Ilmu Pengetahuan Alam',
            'nim_prefix' => '4',
        ]);

        $rawClaims = [
            'sub' => 'kc-sub-999',
            'NIK' => '1271010101010001',
            'user_group' => ['/Mahasiswa'],
            'email_verified' => true,
            'mobile' => '081200001111',
            'name' => 'Andi Mahasiswa',
            'preferred_username' => '4213250001',
            'kode_identitas' => '4213250001',
            'given_name' => 'Andi',
            'family_name' => 'Mahasiswa',
            'email' => 'andi@mhs.unimed.ac.id',
        ];

        $socialiteUser = (new SocialiteTwoUser)->setRaw($rawClaims)->map([
            'id' => 'kc-sub-999',
            'nickname' => '4213250001',
            'name' => 'Andi Mahasiswa',
            'email' => 'andi@mhs.unimed.ac.id',
        ]);

        Socialite::fake('keycloak', $socialiteUser);

        $response = $this->get(route('auth.keycloak.callback'));

        $response->assertRedirect(route('mahasiswa.dashboard'));
        $response->assertSessionMissing('success');
        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'email' => 'andi@mhs.unimed.ac.id',
            'role' => UserRole::MAHASISWA->value,
            'keycloak_sub' => 'kc-sub-999',
            'kode_identitas' => '4213250001',
            'nik' => '1271010101010001',
            'faculty_id' => $fmipa->id,
        ]);

        $this->get(route('mahasiswa.dashboard'))->assertOk();
        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_pegawai_or_non_mahasiswa_sso_group_is_rejected_on_keycloak_callback(): void
    {
        $this->createOpenSchedule();

        $socialiteUser = (new SocialiteTwoUser)->setRaw([
            'sub' => 'kc-sub-pegawai-001',
            'kode_identitas' => '198501012010121001',
            'user_group' => ['/Pegawai'],
            'name' => 'Budi Pegawai UNIMED',
            'email' => 'pegawai@unimed.ac.id',
        ])->map([
            'id' => 'kc-sub-pegawai-001',
            'name' => 'Budi Pegawai UNIMED',
            'email' => 'pegawai@unimed.ac.id',
        ]);

        Socialite::fake('keycloak', $socialiteUser);

        $response = $this->get(route('auth.keycloak.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error', 'Akses ditolak. Hanya akun dengan grup Mahasiswa yang diperbolehkan login ke PEMIRA UNIMED.');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'pegawai@unimed.ac.id']);
    }

    public function test_admin_account_cannot_be_hijacked_via_keycloak_callback(): void
    {
        $this->createOpenSchedule();

        User::factory()->admin()->create([
            'email' => 'admin@unimed.ac.id',
        ]);

        $socialiteUser = (new SocialiteTwoUser)->setRaw([
            'sub' => 'kc-sub-admin-attempt',
            'kode_identitas' => '12345678',
            'user_group' => ['/Mahasiswa'],
            'name' => 'Fake Admin',
            'email' => 'admin@unimed.ac.id',
        ])->map([
            'id' => 'kc-sub-admin-attempt',
            'name' => 'Fake Admin',
            'email' => 'admin@unimed.ac.id',
        ]);

        Socialite::fake('keycloak', $socialiteUser);

        $response = $this->get(route('auth.keycloak.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();

        $this->assertDatabaseHas('users', [
            'email' => 'admin@unimed.ac.id',
            'role' => UserRole::ADMIN->value,
        ]);
    }
}
