<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AdminController;
use App\Http\Controllers\WebsiteController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\AkunController;
use App\Models\MonitoringLog;
use App\Models\Website;
use Illuminate\Http\Request;


/*
|--------------------------------------------------------------------------
| LOGIN
|--------------------------------------------------------------------------
*/

Route::get('/', [AdminController::class, 'login'])
    ->name('login');

Route::post('/admin/login', [AdminController::class, 'authenticate'])
    ->name('login.process');

Route::get('/captcha', [AdminController::class, 'captcha'])
    ->name('captcha.generate');

Route::get('/captcha/refresh', [AdminController::class, 'captcha'])
    ->name('captcha.refresh');


/*
|--------------------------------------------------------------------------
| ADMINh  
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    // DASHBOARD
    Route::get('/admin/dashboard', [WebsiteController::class, 'dashboard'])
        ->name('dashboard');


    // DAFTAR WEBSITE
    Route::get('/admin/website', [WebsiteController::class, 'index'])
        ->name('website.index');

    Route::get('/admin/captcha/delete-all-websites', [AdminController::class, 'captcha'])
        ->middleware('role:admin')
        ->name('website.delete-all.captcha');

    Route::delete('/admin/websites', [WebsiteController::class, 'destroyAll'])
        ->middleware('role:admin')
        ->name('website.destroy.all');


    // TAMBAH WEBSITE
    Route::get('/admin/website/create', [WebsiteController::class, 'create'])
        ->middleware('role:admin,kabid')
        ->name('website.create');

    // EDIT WEBSITE
    Route::get('/admin/website/{website}/edit', [WebsiteController::class, 'edit'])
        ->middleware('role:admin,kabid')
        ->name('website.edit');

    Route::put('/admin/website/{website}', [WebsiteController::class, 'update'])
        ->middleware('role:admin,kabid')
        ->name('website.update');


    // SIMPAN WEBSITE
    Route::post('/admin/website', [WebsiteController::class, 'store'])
        ->middleware('role:admin,kabid')
        ->name('website.store');

    Route::post('/admin/website/import', [WebsiteController::class, 'import'])
        ->middleware('role:admin,kabid')
        ->name('website.import');


    // CEK SATU WEBSITE
    Route::post('/admin/website/{website}/check', [MonitoringController::class, 'check'])
        ->middleware('role:admin,kabid')
        ->name('website.check');


    // CEK SEMUA WEBSITE
    Route::post('/admin/websites/check-all', [MonitoringController::class, 'checkAll'])
        ->middleware('role:admin,kabid')
        ->name('website.check.all');

    Route::post('/admin/monitoring/realtime', [MonitoringController::class, 'checkAllRealtime'])
        ->middleware('role:admin,kabid')
        ->name('monitoring.realtime');

    Route::get('/admin/monitoring/realtime/{batchId}', [MonitoringController::class, 'realtimeBatchStatus'])
        ->middleware('role:admin,kabid')
        ->name('monitoring.realtime.status');


    // RIWAYAT
    Route::get('/admin/riwayat', function (Request $request) {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $search = $validated['search'] ?? '';
        $latestIncidentAt = MonitoringLog::query()
            ->select('checked_at')
            ->whereColumn('website_id', 'websites.id')
            ->whereIn('status', ['Offline', 'Warning'])
            ->latest('checked_at')
            ->limit(1);
        $latestIncidentStatus = MonitoringLog::query()
            ->select('status')
            ->whereColumn('website_id', 'websites.id')
            ->whereIn('status', ['Offline', 'Warning'])
            ->latest('checked_at')
            ->limit(1);

        $websites = Website::query()
            ->select('websites.*')
            ->selectSub($latestIncidentAt, 'latest_incident_at')
            ->selectSub($latestIncidentStatus, 'latest_incident_status')
            ->withCount(['monitoringLogs as incident_count' => function ($query) {
                $query->whereIn('status', ['Offline', 'Warning']);
            }])
            ->whereHas('monitoringLogs', function ($query) {
                $query->whereIn('status', ['Offline', 'Warning']);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('nama_website', 'like', "%{$search}%")
                        ->orWhere('url', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('latest_incident_at')
            ->paginate(12)
            ->withQueryString();

        return view('dashboard.admin.riwayat.index', [
            'websites' => $websites,
            'search' => $search,
        ]);
    })->name('riwayat.index');

    Route::get('/admin/riwayat/{website}', function (Website $website) {
        $logs = $website->monitoringLogs()
            ->whereIn('status', ['Offline', 'Warning'])
            ->latest('checked_at')
            ->paginate(50);

        return view('dashboard.admin.riwayat.detail', [
            'website' => $website,
            'logs' => $logs,
        ]);
    })->name('riwayat.website');


    // MONITORING
    Route::get('/admin/monitoring', [WebsiteController::class, 'monitoring'])
        ->name('monitoring.index');


    // PENGATURAN
    Route::get('/admin/pengaturan', [SettingsController::class, 'index'])
        ->middleware('role:admin,kabid')
        ->name('pengaturan.index');

    Route::post('/admin/pengaturan', [SettingsController::class, 'update'])
        ->middleware('role:admin,kabid')
        ->name('pengaturan.update');

    // AKUN
    Route::get('/admin/akun', [AkunController::class, 'index'])
        ->middleware('role:admin')
        ->name('akun.index');

    Route::post('/admin/akun', [AkunController::class, 'create'])
        ->middleware('role:admin')
        ->name('akun.create');

    Route::put('/admin/akun/{user}', [AkunController::class, 'update'])
        ->middleware('role:admin')
        ->name('akun.update');

    Route::delete('/admin/akun/{user}', [AkunController::class, 'destroy'])
        ->middleware('role:admin')
        ->name('akun.destroy');

    // HAPUS WEBSITE
    Route::delete('/admin/website/{website}', [WebsiteController::class, 'destroy'])
        ->middleware('role:admin,kabid')
        ->name('website.destroy');

    // HAPUS SEMUA LOG MONITORING
    Route::delete('/admin/riwayat', [MonitoringController::class, 'destroyAllLogs'])
        ->middleware('role:admin,kabid')
        ->name('riwayat.destroy');

    // LOGOUT
    Route::post('/admin/logout', [AdminController::class, 'logout'])
        ->name('logout');
});
