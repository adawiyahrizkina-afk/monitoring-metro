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
            ->assertSee('kabid');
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
}
