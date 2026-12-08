<?php

namespace Tests\Feature;

use App\Models\MonitoringLog;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WebsiteBulkDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_all_websites_and_monitoring_logs_with_password_and_captcha(): void
    {
        $admin = $this->admin();
        $website = $this->website();
        MonitoringLog::create([
            'website_id' => $website->id,
            'status' => 'Online',
            'checked_at' => now(),
        ]);

        $this->actingAs($admin)
            ->withSession(['delete_all_websites_captcha_code' => 'ABC123'])
            ->delete(route('website.destroy.all'), [
                'password' => 'correct-password',
                'captcha' => 'abc123',
            ])
            ->assertRedirect(route('website.index'))
            ->assertSessionHas('success', '1 website beserta riwayat monitoring berhasil dihapus.');

        $this->assertDatabaseMissing('websites', ['id' => $website->id]);
        $this->assertDatabaseMissing('monitoring_logs', ['website_id' => $website->id]);
    }

    public function test_bulk_deletion_requires_the_current_password(): void
    {
        $website = $this->website();

        $this->actingAs($this->admin())
            ->withSession(['delete_all_websites_captcha_code' => 'ABC123'])
            ->from(route('website.index'))
            ->delete(route('website.destroy.all'), [
                'password' => 'wrong-password',
                'captcha' => 'ABC123',
            ])
            ->assertRedirect(route('website.index'))
            ->assertSessionHasErrorsIn('deleteAllWebsites', 'password')
            ->assertSessionHas('openDeleteAllWebsitesModal', true);

        $this->assertDatabaseHas('websites', ['id' => $website->id]);
        $this->assertNull(session('delete_all_websites_captcha_code'));
    }

    public function test_bulk_deletion_rejects_an_invalid_captcha(): void
    {
        $website = $this->website();

        $this->actingAs($this->admin())
            ->withSession(['delete_all_websites_captcha_code' => 'ABC123'])
            ->from(route('website.index'))
            ->delete(route('website.destroy.all'), [
                'password' => 'correct-password',
                'captcha' => 'WRONG1',
            ])
            ->assertRedirect(route('website.index'))
            ->assertSessionHasErrorsIn('deleteAllWebsites', 'captcha')
            ->assertSessionHas('openDeleteAllWebsitesModal', true);

        $this->assertDatabaseHas('websites', ['id' => $website->id]);
    }

    public function test_only_admins_can_access_bulk_deletion_and_its_captcha(): void
    {
        $website = $this->website();
        $kabid = User::create([
            'name' => 'Kabid',
            'email' => 'kabid@example.test',
            'password' => Hash::make('correct-password'),
            'role' => 'kabid',
        ]);

        $this->actingAs($kabid)
            ->get(route('website.index'))
            ->assertOk()
            ->assertDontSee('data-open-delete-all-websites', false);

        $this->delete(route('website.destroy.all'))->assertForbidden();
        $this->get(route('website.delete-all.captcha'))->assertForbidden();
        $this->assertDatabaseHas('websites', ['id' => $website->id]);
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('correct-password'),
            'role' => 'admin',
        ]);
    }

    private function website(): Website
    {
        return Website::create([
            'nama_website' => 'Website Tes',
            'instansi' => 'Instansi Tes',
            'url' => 'https://example.test',
        ]);
    }
}
