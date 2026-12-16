<?php

namespace App\Http\Controllers;

use App\Services\BmkgNowcast;
use App\Services\BmkgNowcastDestination;
use App\Services\BmkgNowcastSnapshot;
use App\Services\DemoWeatherRegion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use UnexpectedValueException;

class WeatherWarningController extends Controller
{
    public function check(Request $request, BmkgNowcast $nowcast, BmkgNowcastSnapshot $store)
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $lat = (float) $validated['lat'];
        $lng = (float) $validated['lng'];

        $checkedAt = now();
        if (DemoWeatherRegion::enabled()) {
            return response()->json([
                'status' => 'unknown',
                'message' => 'Demonstrasi lokal. Cakupan peringatan resmi tidak diperiksa.',
                'warnings' => [],
                'source' => 'Contoh Data SiagaNow',
                'source_url' => null,
                'checked_at' => $checkedAt->toIso8601String(),
                'fetched_at' => null,
                'completeness' => 'unavailable',
                'failures' => [],
            ], 503);
        }
        try {
            $snapshot = $store->read();
            $result = $nowcast->evaluate($snapshot, $checkedAt, $lat, $lng);
            if ($result['completeness'] !== 'unavailable') {
                return response()->json([
                    'status' => $result['status'],
                    'message' => $result['message'],
                    'location' => ['lat' => $lat, 'lng' => $lng],
                    'warnings' => $result['warnings'],
                    'source' => 'BMKG',
                    'source_url' => BmkgNowcastDestination::FEED_URL,
                    'checked_at' => $checkedAt->toIso8601String(),
                    'fetched_at' => $snapshot['fetched_at'],
                    'completeness' => $result['completeness'],
                    'failures' => $result['failures'],
                ], $result['status'] === 'unknown' ? 503 : 200);
            }
        } catch (\Throwable $e) {
            $failure = $e instanceof UnexpectedValueException ? 'cache_untrusted' : 'evaluation_unavailable';
            Log::warning('Gagal mengambil peringatan BMKG', [
                'stage' => $failure === 'cache_untrusted' ? 'cache_evaluate' : 'point_evaluate',
                'reason' => $failure,
            ]);
            $result = ['failures' => [['code' => $failure, 'count' => null]]];
        }

        return response()->json([
            'status' => 'unknown',
            'message' => 'Feed BMKG atau detail wilayah belum dapat diverifikasi. Coba lagi nanti.',
            'warnings' => [],
            'source' => 'BMKG',
            'source_url' => BmkgNowcastDestination::FEED_URL,
            'checked_at' => $checkedAt->toIso8601String(),
            'fetched_at' => null,
            'completeness' => 'unavailable',
            'failures' => $result['failures'],
        ], 503);
    }
}
