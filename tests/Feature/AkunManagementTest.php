<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AkunManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_an_account_and_see_it_in_the_account_list(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->post(route('akun.create'), [
                'nama' => 'Pengguna Baru',
                'email' => 'pengguna@example.test',
                'password' => 'secret123',
                'role' => 'kabid',
            ])
            ->assertRedirect(route('akun.index'))
            ->assertSessionHas('success', 'Akun berhasil dibuat.');

        $account = User::where('email', 'pengguna@example.test')->firstOrFail();
        $this->assertSame('Pengguna Baru', $account->name);
        $this->assertSame('kabid', $account->role);
        $this->assertTrue(Hash::check('secret123', $account->password));

        $this->actingAs($admin)
            ->get(route('akun.index'))
            ->assertOk()
            ->assertSee('Pengguna Baru')
            ->assertSee('pengguna@example.test')
            ->assertSee('kabid')
            ->assertSee('Edit')
            ->assertSee('Hapus');
    }

    public function test_account_creation_rejects_duplicate_emails_and_invalid_roles(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->post(route('akun.create'), [
                'nama' => 'Akun Salah',
                'email' => 'admin@example.test',
                'password' => 'secret123',
                'role' => 'superadmin',
            ])
            ->assertSessionHasErrors(['email', 'role']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_admin_can_update_an_account_and_leave_password_unchanged(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);
        $account = User::create([
            'name' => 'Nama Lama',
            'email' => 'lama@example.test',
            'password' => Hash::make('old-password'),
            'role' => 'user',
        ]);

        $this->actingAs($admin)
            ->put(route('akun.update', $account), [
                'nama' => 'Nama Baru',
                'email' => 'baru@example.test',
                'role' => 'kabid',
            ])
            ->assertRedirect(route('akun.index'))
            ->assertSessionHas('success', 'Akun berhasil diperbarui.');

        $account->refresh();
        $this->assertSame('Nama Baru', $account->name);
        $this->assertSame('baru@example.test', $account->email);
        $this->assertSame('kabid', $account->role);
        $this->assertTrue(Hash::check('old-password', $account->password));
    }

    public function test_admin_can_delete_another_account(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);
        $account = User::create([
            'name' => 'Pengguna',
            'email' => 'pengguna@example.test',
            'password' => Hash::make('password'),
            'role' => 'user',
        ]);

        $this->actingAs($admin)
            ->delete(route('akun.destroy', $account))
            ->assertRedirect(route('akun.index'))
            ->assertSessionHas('success', 'Akun berhasil dihapus.');

        $this->assertDatabaseMissing('users', ['id' => $account->id]);
    }

    public function test_admin_cannot_delete_themselves_or_demote_the_last_admin(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->delete(route('akun.destroy', $admin))
            ->assertSessionHas('error', 'Akun yang sedang digunakan tidak dapat dihapus.');

        $this->put(route('akun.update', $admin), [
            'nama' => $admin->name,
            'email' => $admin->email,
            'role' => 'user',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
    }
}
