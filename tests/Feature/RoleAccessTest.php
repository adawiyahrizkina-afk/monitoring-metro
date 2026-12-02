<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_websites_but_cannot_manage_them_or_access_accounts(): void
    {
        $user = $this->userWithRole('user');
        $website = Website::create([
            'nama_website' => 'Website Tes',
            'instansi' => 'Instansi Tes',
            'url' => 'https://example.test',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('https://example.test')
            ->assertDontSee('Tambah Website')
            ->assertDontSee('Cek Semua Website');

        $this->get(route('website.index'))
            ->assertOk()
            ->assertSee('https://example.test')
            ->assertDontSee('Edit')
            ->assertDontSee('Hapus');

        $this->get(route('akun.index'))->assertForbidden();
        $this->get(route('pengaturan.index'))->assertForbidden();
        $this->post(route('website.store'), [])->assertForbidden();
        $this->delete(route('website.destroy', $website))->assertForbidden();
        $this->delete(route('riwayat.destroy'))->assertForbidden();

        $this->assertDatabaseHas('websites', ['id' => $website->id]);
    }

    public function test_kabid_can_manage_websites_but_cannot_access_accounts(): void
    {
        $kabid = $this->userWithRole('kabid');

        $this->actingAs($kabid)
            ->get(route('website.create'))
            ->assertRedirect(route('website.index', ['action' => 'add']));

        $this->get(route('pengaturan.index'))->assertOk();
        $this->get(route('akun.index'))->assertForbidden();
        $this->post(route('akun.create'), [])->assertForbidden();
    }

    public function test_admin_can_access_account_management(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('akun.index'))
            ->assertOk();
    }

    private function userWithRole(string $role): User
    {
        return User::create([
            'name' => ucfirst($role),
            'email' => "{$role}@example.test",
            'password' => 'password',
            'role' => $role,
        ]);
    }
}
