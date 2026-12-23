<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AffectedRoadController;
use App\Http\Controllers\Admin\AiMonitoringController;
use App\Http\Controllers\Admin\AlertController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HazardZoneController;
use App\Http\Controllers\Admin\NewsController as AdminNewsController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ShelterController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\WebcamMonitoringController;
use App\Http\Controllers\Admin\ManualFloodSimulationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\NotificationCenterController;
use App\Http\Controllers\DisasterReportController;
use App\Http\Controllers\MapsController;
use App\Http\Controllers\NewsPublicController;
use App\Http\Controllers\NewsMediaController;
use App\Http\Controllers\RiskCheckController;
use App\Models\FloodAlertEvent;
use App\Models\Shelter;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    try {
        $featuredShelters = Shelter::query()
            ->whereNotNull('verified_at')
            ->whereBetween('latitude', [-90, 90])
            ->whereBetween('longitude', [-180, 180])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->latest('verified_at')
            ->limit(3)
            ->get(['id', 'name', 'address', 'latitude', 'longitude', 'verified_at', 'source'])
            ->reject(fn (Shelter $shelter) => $shelter->isSimulation());
        $shelterDatabaseAvailable = true;
    } catch (QueryException) {
        Log::warning('Homepage shelter query failed');
        $featuredShelters = collect();
        $shelterDatabaseAvailable = false;
    }

    try {
        $manualFloodSimulations = FloodAlertEvent::query()
            ->where('flood_alert_events.source', 'admin_manual_simulation')
            ->latest('flood_alert_events.created_at')
            ->limit(5)
            ->get([
                'flood_alert_events.source',
                'flood_alert_events.status',
                'flood_alert_events.location',
                'flood_alert_events.water_level_cm',
                'flood_alert_events.observed_at',
            ]);
    } catch (QueryException) {
        Log::warning('Homepage manual flood simulation query failed');
        $manualFloodSimulations = null;
    }

    $training = app(\App\Services\ResidentTraining::class)->read();

    return view('welcome', [
        'training' => $training,
        'demoMode' => (bool) config('siaganow.demo_mode'),
        'demoWeather' => config('siaganow.demo_weather'),
        'demoStatistics' => $training['statistics'] ?? config('siaganow.demo_statistics'),
        'featuredShelters' => $featuredShelters,
        'shelterDatabaseAvailable' => $shelterDatabaseAvailable,
        'manualFloodSimulations' => $manualFloodSimulations?->whereStrict('source', 'admin_manual_simulation'),
    ]);
})->name('home');

// Maps dan pencarian shelter
Route::get('/maps', [MapsController::class, 'index'])
    ->name('maps');

// Konten edukasi bersifat publik.
Route::view('/informasi-banjir', 'informasi-banjir')->name('informasi-banjir');
Route::view('/informasi-longsor', 'informasi-longsor')->name('informasi-longsor');
Route::view('/statistik-kejadian', 'statistik-kejadian')->name('statistik-kejadian');
Route::view('/panduan-kesiapsiagaan', 'panduan-kesiapsiagaan')->name('panduan-kesiapsiagaan');
Route::get('/berita-kebencanaan', [NewsPublicController::class, 'index'])->name('berita-kebencanaan');
Route::get('/berita/{article:slug}', [NewsPublicController::class, 'show'])->name('news.show');
Route::get('/media/berita/{article}', [NewsMediaController::class, 'published'])->whereNumber('article')->name('news.media');
// Halaman yang memerlukan login
Route::middleware(['auth', 'active.account'])->group(function () {
    if (\App\Http\Middleware\ExhibitionScope::enabled()) {
        Route::get('/keluarga', \App\Http\Controllers\Api\VisitorController::class)->name('family.index');
        Route::get('/darurat', \App\Http\Controllers\Api\VisitorController::class)->name('emergency.index');
        Route::post('/keluarga', [\App\Http\Controllers\Api\FamilyGroupController::class, 'store'])->name('family.create');
        Route::post('/keluarga/{familyGroup}/anggota', [\App\Http\Controllers\Api\FamilyGroupController::class, 'storeMember'])->name('family.member');
        Route::put('/keluarga/{familyGroup}/titik', [\App\Http\Controllers\Api\FamilyGroupController::class, 'meetingPoint'])->name('family.point');
        Route::put('/keluarga/{familyGroup}/status', [\App\Http\Controllers\Api\FamilyParticipantController::class, 'safety'])
            ->defaults('participant', 'owner')->name('family.safety');
    }
    Route::get('/risk-check', [RiskCheckController::class, 'index'])
        ->name('risk-check');

    Route::post('/risk-check', [RiskCheckController::class, 'store'])
        ->name('risk-check.store');

    Route::get('/report', function () {
        return view('report');
    })->name('report');

    Route::post('/report', [DisasterReportController::class, 'store'])
        ->name('report.store');

    Route::get('/report/status', [DisasterReportController::class, 'index'])
        ->name('report.status');
    Route::get('/report/status/{report}', [DisasterReportController::class, 'detail'])->whereNumber('report')->name('report.detail');

    // Profil pengguna
    Route::get('/profil', function () {
        return view('profil');
    })->name('profil');
    Route::post('/profil', [ProfileController::class, 'update'])->middleware('throttle:12,1')->name('profil.update');
    Route::get('/profil/avatar', [ProfileController::class, 'avatar'])->name('profil.avatar');

    Route::get('/notifications', [NotificationCenterController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{event}', [NotificationCenterController::class, 'show'])->name('notifications.show');
    Route::post('/notifications/{event}/read', [NotificationCenterController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/reports/{notice}/read', [NotificationCenterController::class, 'readReport'])
        ->whereNumber('notice')->name('notifications.report.read');
});

// Autentikasi untuk pengguna yang belum login
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:auth-login')
        ->name('login.store');

    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:auth-registration')
        ->name('register.store');
});

// Logout hanya untuk pengguna yang sudah login
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'create'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'store'])->middleware('throttle:auth-login')->name('login.store');
    });

    Route::middleware(['auth', 'active.account'])->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');

        Route::middleware('admin.permission:dashboard.view')->group(function () {
            Route::get('/', DashboardController::class)->name('dashboard');
        });

        Route::middleware('admin.permission:alerts.manage')->group(function () {
            Route::resource('alerts', AlertController::class)->except('show', 'destroy');
            Route::patch('/alerts/{alert}/verification', [AlertController::class, 'verify'])->name('alerts.verify');
            Route::patch('/alerts/{alert}/status', [AlertController::class, 'updateStatus'])->name('alerts.status');
        });

        Route::middleware('admin.permission:zones.manage')->group(function () {
            Route::get('/hazard-zones', [HazardZoneController::class, 'index'])->name('zones.index');
            Route::get('/hazard-zones/create', [HazardZoneController::class, 'create'])->name('zones.create');
            Route::post('/hazard-zones', [HazardZoneController::class, 'store'])->name('zones.store');
            Route::get('/hazard-zones/{zone}/edit', [HazardZoneController::class, 'edit'])->name('zones.edit');
            Route::put('/hazard-zones/{zone}', [HazardZoneController::class, 'update'])->name('zones.update');
            Route::patch('/hazard-zones/{zone}/verification', [HazardZoneController::class, 'verify'])->name('zones.verify');
        });

        Route::middleware('admin.permission:shelters.manage')->group(function () {
            Route::resource('shelters', ShelterController::class)->except('show', 'destroy');
            Route::patch('/shelters/{shelter}/verification', [ShelterController::class, 'verify'])->name('shelters.verify');
        });

        Route::middleware('admin.permission:reports.manage')->group(function () {
            Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/{report}', [AdminReportController::class, 'show'])->name('reports.show');
            Route::patch('/reports/{report}/status', [AdminReportController::class, 'updateStatus'])->name('reports.status');
            Route::get('/reports/{report}/evidence/{index}/preview', [AdminReportController::class, 'evidencePreview'])->name('reports.evidence-preview');
            Route::get('/reports/{report}/evidence/{index}', [AdminReportController::class, 'evidence'])->name('reports.evidence');
            Route::patch('/reports/{report}/ai-verification', [AdminReportController::class, 'updateAiVerification'])->name('reports.ai-verification');
        });

        Route::middleware('admin.permission:news.manage')->group(function () {
            Route::get('/news/{article}/media', [NewsMediaController::class, 'preview'])->whereNumber('article')->name('news.media');
            Route::resource('news', AdminNewsController::class)->except('show')->parameters(['news' => 'article']);
            Route::patch('/news/{article}/publication', [AdminNewsController::class, 'updatePublication'])->name('news.publication');
        });

        Route::middleware('admin.permission:users.view')->group(function () {
            Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
            Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        });
        Route::middleware('admin.permission:users.manage')->group(function () {
            Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus'])->name('users.status');
            Route::patch('/users/{user}/roles', [AdminUserController::class, 'updateRoles'])->name('users.roles');
        });

        Route::middleware('admin.permission:ai.manage')->group(function () {
            Route::get('/ai/webcam-simulation', [WebcamMonitoringController::class, 'index'])->name('ai.webcam');
            Route::get('/ai/webcam-simulation/data', [WebcamMonitoringController::class, 'data'])->name('ai.webcam.data');
            Route::post('/ai/webcam-simulation/session', [WebcamMonitoringController::class, 'session'])->middleware('throttle:20,1')->name('ai.webcam.session');
            Route::post('/ai/webcam-simulation/stop', [WebcamMonitoringController::class, 'stop'])->middleware('throttle:20,1')->name('ai.webcam.stop');
            Route::get('/ai', [AiMonitoringController::class, 'index'])->name('ai.index');
            Route::post('/ai/cameras', [AiMonitoringController::class, 'storeCamera'])->name('ai.cameras.store');
            Route::get('/ai/cameras/{camera}/edit', [AiMonitoringController::class, 'editCamera'])->name('ai.cameras.edit');
            Route::put('/ai/cameras/{camera}', [AiMonitoringController::class, 'updateCamera'])->name('ai.cameras.update');
            Route::patch('/ai/detections/{detection}/verification', [AiMonitoringController::class, 'verifyDetection'])->name('ai.detections.verify');
        });

        Route::middleware('admin.permission:roads.manage')->group(function () {
            Route::resource('roads', AffectedRoadController::class)->except('show', 'destroy');
            Route::patch('/roads/{road}/verification', [AffectedRoadController::class, 'verify'])->name('roads.verify');
            Route::patch('/roads/{road}/status', [AffectedRoadController::class, 'updateStatus'])->name('roads.status');
        });

        Route::middleware('admin.permission:audit.view')->group(function () {
            Route::get('/audit-logs', AuditLogController::class)->name('audit.index');
        });

        Route::middleware('admin.permission:alerts.manage')->group(function () {
            Route::get('/weather', [DashboardController::class, 'weather'])->name('weather');
        });

        Route::middleware('admin.permission:flood.simulate')->group(function () {
            Route::get('/flood-simulations', [ManualFloodSimulationController::class, 'index'])->name('flood-simulations.index');
            Route::post('/flood-simulations', [ManualFloodSimulationController::class, 'store'])->middleware('throttle:3,1')->name('flood-simulations.store');
        });
    });
});
