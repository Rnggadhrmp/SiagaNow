<?php

namespace App\Services;

use DateTimeInterface;

final class DemoWeatherRegion
{
    private const PROFILES = [
        '13.71.01.1001' => ['Belakang Pondok, Padang Selatan', 28, 78, 'Berawan'],
        '13.71.01.1002' => ['Alang Laweh, Padang Selatan', 26, 86, 'Hujan ringan'],
    ];

    public static function enabled(): bool
    {
        if (! app()->environment('siaganow-demo11') || ! config('siaganow.demo_mode')) {
            return false;
        }

        $root = realpath(sys_get_temp_dir().'/siaganow-demo11');
        $configured = getenv('SIAGANOW_DEMO11_ROOT');
        if ($root === false || ! is_string($configured) || realpath($configured) !== $root) {
            return false;
        }

        $marker = $root.'/.siaganow-demo11-owned';

        return is_file($marker) && ! is_link($marker) && trim((string) file_get_contents($marker)) === 'siaganow-demo11';
    }

    public static function forecast(string $adm4, DateTimeInterface $checkedAt): array
    {
        $profile = self::PROFILES[$adm4] ?? null;
        $base = [
            'data_type' => $profile === null ? 'unavailable' : 'simulation',
            'status' => $profile === null ? 'unavailable' : 'fallback',
            'source' => 'Contoh Data SiagaNow',
            'source_url' => null,
            'message' => $profile === null ? 'Wilayah belum tersedia di demonstrasi.' : 'Simulasi regional. Peringatan resmi tidak diperiksa.',
            'location' => $profile === null ? null : $profile[0].' (simulasi)',
            'administrative_code' => $adm4,
            'updated_at' => null,
            'fetched_at' => null,
            'checked_at' => $checkedAt->format(DATE_ATOM),
        ];
        $forecasts = [];
        if ($profile !== null) {
            [$area, $temperature, $humidity, $condition] = $profile;
            for ($period = 1; $period <= 3; $period++) {
                $forecasts[] = [
                    'temperature' => $temperature - $period + 1,
                    'condition' => $condition,
                    'humidity' => $humidity,
                    'rain_mm' => null,
                    'wind_kmh' => null,
                    'local_datetime' => \Illuminate\Support\Carbon::instance($checkedAt)->copy()->setTimezone('Asia/Jakarta')
                        ->addHours(3 * $period)->toIso8601String(),
                ];
            }
        }

        return $base + ['current' => $forecasts[0] ?? null, 'forecasts' => $forecasts];
    }
}
