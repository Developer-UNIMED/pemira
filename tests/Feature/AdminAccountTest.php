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
        $otherUser = User::factory()->pimpinan()->create([
            'email' => 'pimpinan@unimed.ac.id',
        ]);

        $admin = User::factory()->admin()->create([
            'email' => 'admin@unimed.ac.id',
            'password' => Hash::make('oldpassword123'),
        ]);

        $this->actingAs($admin);

        // Wrong current password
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

        // Duplicate email
        $this->from(route('admin.account.edit'))
            ->put(route('admin.account.update'), [
                'name' => $admin->name,
                'email' => $otherUser->email,
            ])
            ->assertRedirect(route('admin.account.edit'))
            ->assertSessionHasErrors('email');
    }

    public function test_non_admin_roles_cannot_access_admin_account_settings(): void
    {
        $pimpinan = User::factory()->pimpinan()->create();
        $mahasiswa = User::factory()->mahasiswa()->create();

        $this->actingAs($pimpinan);
        $this->get(route('admin.account.edit'))->assertForbidden();
        $this->put(route('admin.account.update'), [])->assertForbidden();

        $this->actingAs($mahasiswa);
        $this->get(route('admin.account.edit'))->assertForbidden();
        $this->put(route('admin.account.update'), [])->assertForbidden();
    }

    public function test_pimpinan_can_update_name_email_and_password_and_other_roles_are_blocked(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin.existing@unimed.ac.id',
        ]);
        $mahasiswa = User::factory()->mahasiswa()->create();
        $pimpinan = User::factory()->pimpinan()->create([
            'name' => 'Pimpinan Lama',
            'email' => 'pimpinan.lama@unimed.ac.id',
            'password' => Hash::make('oldpimpinan123'),
        ]);

        $this->actingAs($pimpinan);

        $this->get(route('pimpinan.account.edit'))
            ->assertOk()
            ->assertSee('Pengaturan Akun')
            ->assertSee('Pimpinan Lama');

        // Update name, email, and password
        $this->put(route('pimpinan.account.update'), [
            'name' => 'Wakil Rektor III UNIMED',
            'email' => 'wr3@unimed.ac.id',
            'current_password' => 'oldpimpinan123',
            'password' => 'newpimpinan456',
            'password_confirmation' => 'newpimpinan456',
        ])->assertRedirect(route('pimpinan.account.edit'))
            ->assertSessionHas('success');

        $pimpinan->refresh();
        $this->assertSame('Wakil Rektor III UNIMED', $pimpinan->name);
        $this->assertSame('wr3@unimed.ac.id', $pimpinan->email);
        $this->assertTrue(Hash::check('newpimpinan456', $pimpinan->password));

        // Duplicate email rejected
        $this->from(route('pimpinan.account.edit'))
            ->put(route('pimpinan.account.update'), [
                'name' => $pimpinan->name,
                'email' => $admin->email,
            ])
            ->assertRedirect(route('pimpinan.account.edit'))
            ->assertSessionHasErrors('email');

        // Admin and Mahasiswa blocked from Pimpinan account route
        $this->actingAs($admin);
        $this->get(route('pimpinan.account.edit'))->assertForbidden();
        $this->put(route('pimpinan.account.update'), [])->assertForbidden();

        $this->actingAs($mahasiswa);
        $this->get(route('pimpinan.account.edit'))->assertForbidden();
        $this->put(route('pimpinan.account.update'), [])->assertForbidden();
    }
}
