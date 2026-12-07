<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_account_settings_and_update_name_and_email(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Admin Lama',
            'email' => 'admin.lama@unimed.ac.id',
            'password' => Hash::make('oldpassword123'),
        ]);

        $this->actingAs($admin);

        $this->get(route('admin.account.edit'))
            ->assertOk()
            ->assertSee('Pengaturan Akun')
            ->assertSee('Admin Lama');

        $this->put(route('admin.account.update'), [
            'name' => 'Admin Baru UNIMED',
            'email' => 'admin.baru@unimed.ac.id',
        ])->assertRedirect(route('admin.account.edit'))
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertSame('Admin Baru UNIMED', $admin->name);
        $this->assertSame('admin.baru@unimed.ac.id', $admin->email);
        $this->assertTrue(Hash::check('oldpassword123', $admin->password));
    }

    public function test_admin_can_update_password_with_valid_current_password(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@unimed.ac.id',
            'password' => Hash::make('oldpassword123'),
        ]);

        $this->actingAs($admin);

        $this->put(route('admin.account.update'), [
            'name' => $admin->name,
            'email' => $admin->email,
            'current_password' => 'oldpassword123',
            'password' => 'newpassword456',
            'password_confirmation' => 'newpassword456',
        ])->assertRedirect(route('admin.account.edit'))
            ->assertSessionHas('success');

        $admin->refresh();
        $this->assertTrue(Hash::check('newpassword456', $admin->password));
        $this->assertFalse(Hash::check('oldpassword123', $admin->password));
    }

    public function test_admin_cannot_update_password_with_wrong_current_password_or_duplicate_email(): void
    {
        $otherAdmin = User::factory()->admin()->create([
            'email' => 'admin2@unimed.ac.id',
        ]);

        $admin = User::factory()->admin()->create([
            'email' => 'admin@unimed.ac.id',
            'password' => Hash::make('oldpassword123'),
        ]);

        $this->actingAs($admin);

        $this->from(route('admin.account.edit'))
            ->put(route('admin.account.update'), [
                'name' => $admin->name,
                'email' => $admin->email,
                'current_password' => 'wrongpass',
                'password' => 'newpassword456',
                'password_confirmation' => 'newpassword456',
            ])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHasErrors('current_password');

        $this->from(route('admin.account.edit'))
            ->put(route('admin.account.update'), [
                'name' => $admin->name,
                'email' => $otherAdmin->email,
            ])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHasErrors('email');
    }

    public function test_mahasiswa_cannot_access_admin_account_settings(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();

        $this->actingAs($mahasiswa);
        $this->get(route('admin.account.edit'))->assertForbidden();
        $this->put(route('admin.account.update'), [])->assertForbidden();
    }
}
