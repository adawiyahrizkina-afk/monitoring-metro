<?php

namespace App\Http\Controllers;

use App\Jobs\CheckWebsite;
use App\Models\MonitoringLog;
use App\Models\Website;
use App\Services\MonitoringLogCleanup;
use App\Services\WebsiteChecker;
use Illuminate\Bus\Batch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;

class MonitoringController extends Controller
{
    /**
     * Cek satu website
     */
    public function check(Request $request, Website $website, WebsiteChecker $checker)
    {
        if ($request->header('X-Monitoring-Batch') !== 'true') {
            app(MonitoringLogCleanup::class)->handle();
        }
        $checker->check($website);

        if ($request->expectsJson()) {
            $website->refresh();

            return response()->json($this->websiteResult($website));
        }

        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                $website->nama_website.' berhasil diperiksa.'
            );
    }

    /**
     * Cek semua website yang monitoringnya aktif
     */
    public function checkAll(Request $request)
    {
        $websites = Website::query()->where('monitoring_aktif', true)->get();

        if ($websites->isEmpty()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'batch_id' => null,
                    'status' => 'complete',
                    'total_jobs' => 0,
                    'processed_jobs' => 0,
                    'failed_jobs' => 0,
                ]);
            }

            return redirect()
                ->route('dashboard')
                ->with(
                    'error',
                    'Belum ada website yang aktif untuk dimonitor.'
                );
        }

        $batch = $this->dispatchWebsiteChecks($websites);

        if ($request->expectsJson()) {
            return response()->json([
                'batch_id' => $batch->id,
                'status' => 'queued',
                'total_jobs' => $batch->totalJobs,
                'processed_jobs' => 0,
                'failed_jobs' => 0,
            ], 202);
        }

        return redirect()
            ->route('dashboard')
            ->with(
                'success',
                'Pengecekan '.$websites->count().' website dimulai di latar belakang.'
            );
    }

    public function checkAllRealtime(): JsonResponse
    {
        app(MonitoringLogCleanup::class)->handle();
        $websites = Website::query()->where('monitoring_aktif', true)->get();

        if ($websites->isEmpty()) {
            return response()->json([
                'batch_id' => null,
                'status' => 'complete',
                'total_jobs' => 0,
                'processed_jobs' => 0,
                'failed_jobs' => 0,
                'websites' => [],
                'checked_at' => now()->toIso8601String(),
            ]);
        }

        $batch = $this->dispatchWebsiteChecks($websites);

        return response()->json([
            'batch_id' => $batch->id,
            'status' => 'queued',
            'total_jobs' => $batch->totalJobs,
            'processed_jobs' => 0,
            'failed_jobs' => 0,
        ], 202);
    }

    public function realtimeBatchStatus(string $batchId): JsonResponse
    {
        $batch = Bus::findBatch($batchId);
        abort_if($batch === null, 404);

        $status = $batch->cancelled()
            ? 'cancelled'
            : ($batch->finished() ? 'complete' : 'running');

        $result = [
            'batch_id' => $batch->id,
            'status' => $status,
            'total_jobs' => $batch->totalJobs,
            'processed_jobs' => $batch->processedJobs(),
            'failed_jobs' => $batch->failedJobs,
        ];

        if ($status === 'complete') {
            $result['websites'] = Website::query()
                ->where('monitoring_aktif', true)
                ->get()
                ->map(fn (Website $website) => $this->websiteResult($website))
                ->values();
            $result['checked_at'] = now()->toIso8601String();
        }

        return response()->json($result);
    }

    public function destroyAllLogs()
    {
        $deletedCount = MonitoringLog::query()->delete();

        return redirect()
            ->route('riwayat.index')
            ->with(
                'success',
                $deletedCount > 0
                    ? "Berhasil menghapus {$deletedCount} log monitoring."
                    : 'Tidak ada log monitoring untuk dihapus.'
            );
    }

    private function dispatchWebsiteChecks(Collection $websites): Batch
    {
        return Bus::batch($websites->map(
            fn (Website $website) => new CheckWebsite($website->id)
        )->all())
            ->name('Website monitoring')
            ->allowFailures()
            ->dispatch();
    }

    private function websiteResult(Website $website): array
    {
        return [
            'id' => $website->id,
            'nama_website' => $website->nama_website,
            'url' => $website->url,
            'status' => $website->status,
            'response_time' => $website->response_time,
            'last_checked_at' => $website->last_checked_at?->toIso8601String(),
            'score' => $website->status === 'Offline' || $website->response_time === null
                ? 0
                : max(0, min(100, (int) round(100 - ($website->response_time / 50)))),
        ];
    }
}
