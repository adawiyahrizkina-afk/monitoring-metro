<?php

namespace App\Jobs;

use App\Models\Website;
use App\Services\WebsiteChecker;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckWebsite implements ShouldQueue
{
    use Batchable;
    use Queueable;

    public int $tries = 1;

    public int $timeout = 20;

    public function __construct(public int $websiteId) {}

    public function handle(WebsiteChecker $checker): void
    {
        $website = Website::query()
            ->whereKey($this->websiteId)
            ->where('monitoring_aktif', true)
            ->first();

        if ($website === null) {
            return;
        }

        $checker->check($website);
    }
}
