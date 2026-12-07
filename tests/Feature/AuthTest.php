<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Faculty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteTwoUser;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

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
        $this->get(route('pimpinan.results.index'))->assertForbidden();
        $this->get(route('mahasiswa.dashboard'))->assertForbidden();

        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect(route('administrator.login'));
        $logoutResponse->assertSessionMissing('success');
        $this->assertGuest();
    }

    public function test_pimpinan_can_login_via_administrator_route_without_sweetalert_flash(): void
    {
        $pimpinan = User::factory()->pimpinan()->create([
            'email' => 'pimpinan@unimed.ac.id',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->post(route('administrator.authenticate'), [
            'email' => 'pimpinan@unimed.ac.id',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('pimpinan.results.index'));
        $response->assertSessionMissing('success');
        $this->assertAuthenticatedAs($pimpinan);

        $this->get(route('pimpinan.results.index'))->assertOk();
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('mahasiswa.dashboard'))->assertForbidden();
    }

    public function test_student_login_page_hides_administrator_login_form(): void
    {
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
        $this->get(route('pimpinan.results.index'))->assertRedirect(route('administrator.login'));
        $this->get(route('mahasiswa.dashboard'))->assertRedirect(route('login'));
    }

    public function test_mahasiswa_can_login_via_keycloak_sso_without_sweetalert_flash(): void
    {
        $fmipa = Faculty::query()->create([
            'code' => 'FMIPA',
            'name' => 'Fakultas Matematika dan Ilmu Pengetahuan Alam',
            'nim_prefix' => '4',
        ]);

        $rawClaims = [
            'sub' => 'kc-sub-999',
            'NIK' => '1271010101010001',
            'user_group' => ['mahasiswa'],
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
        $this->get(route('pimpinan.results.index'))->assertForbidden();
    }

    public function test_admin_account_cannot_be_hijacked_via_keycloak_callback(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@unimed.ac.id',
        ]);

        $socialiteUser = (new SocialiteTwoUser)->setRaw([
            'sub' => 'kc-sub-admin-attempt',
            'kode_identitas' => '12345678',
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
