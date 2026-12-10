<?php

namespace App\Services;

use App\Models\MonitoringLog;
use App\Models\Website;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebsiteChecker
{
    public function check(Website $website): void
    {
        $start = microtime(true);
        $status = 'Offline';
        $description = 'Website tidak dapat diakses.';
        $responseTime = null;

        try {
            $response = Http::timeout(10)
                ->connectTimeout(5)
                ->withHeaders([
                    'User-Agent' => 'Monitoring-Website-Kota-Metro/1.0',
                ])
                ->withOptions([
                    'allow_redirects' => true,
                    'verify' => true,
                ])
                ->get($website->url);

            $responseTime = round((microtime(true) - $start) * 1000);
            $httpStatus = $response->status();

            if ($httpStatus >= 200 && $httpStatus < 400 && $responseTime <= 1000) {
                $status = 'Online';
                $description = 'Website dapat diakses dengan normal. HTTP '.$httpStatus.'.';
            } elseif ($httpStatus >= 200 && $httpStatus < 400) {
                $status = 'Warning';
                $description = 'Website dapat diakses tetapi respons lambat. HTTP '.$httpStatus.'.';
            } else {
                $description = 'Website memberikan HTTP status '.$httpStatus.'.';
            }
        } catch (\Throwable $exception) {
            $responseTime = round((microtime(true) - $start) * 1000);
            $description = 'Website tidak dapat diakses. Koneksi gagal atau timeout.';

            Log::error('Monitoring website gagal', [
                'website' => $website->url,
                'error' => $exception->getMessage(),
            ]);
        }

        $website->update([
            'status' => $status,
            'response_time' => $responseTime,
            'last_checked_at' => now(),
        ]);

        MonitoringLog::create([
            'website_id' => $website->id,
            'nama_website' => $website->nama_website,
            'url' => $website->url,
            'status' => $status,
            'response_time' => $responseTime,
            'checked_at' => now(),
            'keterangan' => $description,
        ]);
    }
}
