<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MonitoringCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_website_check_returns_json_and_records_the_result(): void
    {
        Http::fake([
            'https://example.test' => Http::response('OK', 200),
        ]);

        $website = $this->createWebsite();

        $response = $this->actingAs(User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'password',
            'role' => 'admin',
        ]))->withHeader('Sec-Fetch-Site', 'same-origin')
            ->postJson(route('website.check', $website));

        $response->assertOk()
            ->assertJsonPath('id', $website->id)
            ->assertJsonPath('status', 'Online');

        $this->assertDatabaseHas('monitoring_logs', [
            'website_id' => $website->id,
            'nama_website' => $website->nama_website,
            'url' => $website->url,
            'status' => 'Online',
        ]);
    }

    public function test_realtime_check_queues_active_websites_without_waiting_for_them(): void
    {
        $this->app['config']->set('queue.default', 'database');
        Http::fake([
            'https://example.test' => Http::response('OK', 200),
        ]);
        $website = $this->createWebsite();
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(
                'data-check-status-url-template="'.route('monitoring.realtime.status', ['batchId' => '__BATCH_ID__']).'"',
                false
            )
            ->assertSee(
                'data-status-url-template="'.route('monitoring.realtime.status', ['batchId' => '__BATCH_ID__']).'"',
                false
            );

        $response = $this->withHeader('Sec-Fetch-Site', 'same-origin')
            ->postJson(route('monitoring.realtime'));

        $response->assertAccepted()
            ->assertJsonPath('status', 'queued')
            ->assertJsonPath('total_jobs', 1);

        $batchId = $response->json('batch_id');
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseMissing('monitoring_logs', [
            'website_id' => $website->id,
        ]);

        $this->getJson(route('monitoring.realtime.status', $batchId))
            ->assertOk()
            ->assertJsonPath('status', 'running')
            ->assertJsonPath('processed_jobs', 0);

        $this->artisan('queue:work', ['--once' => true])->assertExitCode(0);

        $this->getJson(route('monitoring.realtime.status', $batchId))
            ->assertOk()
            ->assertJsonPath('status', 'complete')
            ->assertJsonPath('websites.0.id', $website->id)
            ->assertJsonPath('websites.0.status', 'Online');
    }

    private function createWebsite(): Website
    {
        return Website::create([
            'nama_website' => 'Website Tes',
            'instansi' => 'Instansi Tes',
            'url' => 'https://example.test',
            'monitoring_aktif' => true,
        ]);
    }
}
