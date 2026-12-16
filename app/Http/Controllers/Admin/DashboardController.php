<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAlert;
use App\Models\AdminAuditLog;
use App\Models\AiCameraSource;
use App\Models\DisasterReport;
use App\Models\NewsArticle;
use App\Models\Shelter;
use App\Models\User;
use App\Models\WeatherWarning;
use App\Services\BmkgForecastService;
use App\Services\BmkgNowcast;
use App\Services\BmkgNowcastSnapshot;
use App\Services\FloodDetectionService;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use RuntimeException;
use UnexpectedValueException;

class DashboardController extends Controller
{
    public function __invoke(FloodDetectionService $floodDetection): View
    {
        $canMonitor = auth()->user()->hasAdminPermission('ai.manage');

        return view('admin.dashboard', [
            'stats' => [
                'users' => $this->optionalQuery('users', static fn () => User::query()->count()),
                'reports' => $this->optionalQuery('reports', static fn () => DisasterReport::query()->count()),
                'pendingReports' => $this->optionalQuery('pendingReports', static fn () => DisasterReport::query()
                    ->whereIn('status', ['submitted', 'pending', 'under_review'])->count()),
                'verifiedShelters' => $this->optionalQuery('verifiedShelters', static fn () => Shelter::query()
                    ->whereNotNull('verified_at')->count()),
                'news' => $this->optionalQuery('news', static fn () => NewsArticle::query()->count()),
                'activeAlerts' => $this->optionalQuery('activeAlerts', static fn () => AdminAlert::publiclyActive()->count()),
            ],
            'aiSummary' => $canMonitor ? $floodDetection->summary() : null,
            'aiCameraCount' => $canMonitor ? $this->optionalQuery('aiCameraCount', static fn () => AiCameraSource::query()->count()) : null,
            'recentActivity' => $this->optionalQuery('recentActivity', static fn () => AdminAuditLog::query()
                ->with('actor')->latest('created_at')->limit(8)->get()),
        ]);
    }

    public function weather(
        BmkgForecastService $forecastService,
        BmkgNowcast $nowcast,
        BmkgNowcastSnapshot $store,
    ): View
    {
        $checkedAt = now();
        $forecast = $forecastService->getForecast($checkedAt);
        $snapshot = $this->nowcastStatus($nowcast, $store, $checkedAt);
        try {
            $warnings = WeatherWarning::query()->latest('last_fetched_at')->paginate(15)
                ->through(fn (WeatherWarning $warning) => $this->presentWeatherWarning($warning, $checkedAt));
        } catch (QueryException) {
            Log::warning('Admin weather source unavailable', ['component' => 'warning_inventory']);
            $warnings = null;
        }

        return view('admin.weather', [
            'forecast' => $forecast,
            'snapshot' => $snapshot,
            'checkedAt' => $checkedAt,
            'warnings' => $warnings,
        ]);
    }

    private function nowcastStatus(BmkgNowcast $nowcast, BmkgNowcastSnapshot $store, Carbon $checkedAt): array
    {
        try {
            $snapshot = $store->read();
        } catch (RuntimeException) {
            Log::warning('Admin weather source unavailable', ['component' => 'nowcast_snapshot']);
            $snapshot = null;
        }

        try {
            return $nowcast->snapshotStatus($snapshot, $checkedAt);
        } catch (UnexpectedValueException) {
            Log::warning('Admin weather source unavailable', ['component' => 'nowcast_snapshot']);

            return $nowcast->snapshotStatus(null, $checkedAt);
        }
    }

    private function presentWeatherWarning(WeatherWarning $warning, Carbon $checkedAt): array
    {
        // Scheduler normalizes CAP instants to UTC before persistence; avoid permissive datetime casts for legacy rows.
        $effective = $this->storedWeatherTime($warning->getRawOriginal('effective_at'));
        $expires = $this->storedWeatherTime($warning->getRawOriginal('expires_at'));
        $status = match (true) {
            $effective === null, $expires === null, $effective > $expires => 'unknown',
            $checkedAt < $effective => 'scheduled',
            $checkedAt > $expires => 'expired',
            default => 'within_period',
        };

        return [
            'title' => $warning->title,
            'area' => $warning->area_description,
            'source' => $warning->source,
            'effective_at' => $effective,
            'expires_at' => $expires,
            'fetched_at' => $this->storedWeatherTime($warning->getRawOriginal('last_fetched_at')),
            'status' => $status,
        ];
    }

    private function storedWeatherTime(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value) || !preg_match('/\A(?!0000)\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\z/', $value)) {
            return null;
        }

        $instant = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('UTC'));

        return $instant === false || $instant->format('Y-m-d H:i:s') !== $value ? null : $instant;
    }

    private function optionalQuery(string $component, Closure $query): int|Collection|null
    {
        try {
            return $query();
        } catch (QueryException) {
            Log::warning('Admin dashboard query failed', ['component' => $component]);

            return null;
        }
    }
}
