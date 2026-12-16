<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use ErrorException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use UnexpectedValueException;

class BmkgForecastService
{
    private const ENDPOINT = 'https://www.bmkg.go.id/publik/cuaca';

    private const PADANG_ADM4 = '13.71.01.1001';

    public function getForecast(?DateTimeInterface $checkedAt = null): array
    {
        $adm4 = trim((string) config('siaganow.bmkg_adm4'));
        if (DemoWeatherRegion::enabled()) {
            return DemoWeatherRegion::forecast($adm4, $checkedAt ?? now());
        }

        if (! preg_match('/^\d{2}\.\d{2}\.\d{2}\.\d{4}$/', $adm4)) {
            return $this->unavailable('Kode wilayah BMKG belum dikonfigurasi.', $checkedAt);
        }

        try {
            $snapshot = $this->snapshot($adm4);
        } catch (LockTimeoutException) {
            return $this->unavailable('Prakiraan BMKG sedang diperbarui. Coba lagi nanti.', $checkedAt);
        } catch (HttpClientException|UnexpectedValueException|ErrorException $exception) {
            Log::warning('Prakiraan BMKG tidak dapat dimuat', [
                'exception' => $exception::class,
            ]);

            // Reviewed regional examples have their own fixed clock and never enter the BMKG feed.
            if (config('siaganow.demo_mode') && app(ResidentTraining::class)->read() === null) {
                $demo = config('siaganow.demo_weather');

                return [
                    'data_type' => 'simulation',
                    'status' => 'fallback',
                    'source' => 'Contoh Data SiagaNow',
                    'source_url' => self::ENDPOINT,
                    'message' => 'Permintaan ke BMKG gagal. Angka berikut hanya contoh demonstrasi.',
                    'location' => $demo['location'],
                    'updated_at' => null,
                    'fetched_at' => null,
                    'checked_at' => ($checkedAt ?? now())->format(DATE_ATOM),
                    'current' => [
                        'temperature' => $demo['temperature'],
                        'condition' => $demo['condition'],
                        'humidity' => $demo['humidity'] ?? null,
                        'rain_mm' => $demo['rain_mm'] ?? null,
                        'wind_kmh' => null,
                        'local_datetime' => null,
                    ],
                    'forecasts' => collect(config('siaganow.demo_forecasts', []))
                        ->values()
                        ->map(fn (array $period, int $index) => array_merge($period, [
                            'local_datetime' => now('Asia/Jakarta')
                                ->addHours(($index + 1) * 3)
                                ->toIso8601String(),
                        ]))
                        ->all(),
                ];
            }

            return $this->unavailable('Data prakiraan BMKG gagal diambil. Coba lagi nanti.', $checkedAt);
        }

        return $this->evaluate($snapshot, $adm4, $checkedAt ?? now());
    }

    private function snapshot(string $adm4): mixed
    {
        $cache = Cache::store('file');
        $key = 'bmkg_forecast_adm4_v2_'.str_replace('.', '_', $adm4);
        $snapshot = $cache->get($key);
        if ($snapshot !== null) {
            return $snapshot;
        }

        $lock = $cache->lock($key.':refresh', 30);
        $deadline = hrtime(true) + 2_000_000_000;
        do {
            if ($lock->get()) {
                try {
                    return $cache->remember($key, now()->addMinutes(45), fn () => $this->fetch($adm4));
                } finally {
                    $lock->release();
                }
            }
            $remaining = $deadline - hrtime(true);
            if ($remaining <= 0) {
                break;
            }
            usleep((int) min(50_000, ceil($remaining / 1_000)));
        } while (hrtime(true) < $deadline);

        // The owner may have published just as the wait expired.
        return $cache->get($key) ?? throw new LockTimeoutException();
    }

    private function fetch(string $adm4): array
    {
        $response = Http::acceptJson()
            ->withUserAgent('SiagaNow/1.0 (public weather display)')
            ->withoutRedirecting()
            ->connectTimeout(4)
            ->timeout(8)
            ->get(self::ENDPOINT.'/'.$adm4);
        if (! $response->successful()) {
            throw new RequestException($response);
        }

        $payload = $response->json();
        $location = data_get($payload, 'lokasi');
        $groups = data_get($payload, 'data');

        if (! is_array($location) || data_get($location, 'adm4') !== $adm4 || ! is_array($groups)) {
            throw new \UnexpectedValueException('Respons BMKG tidak memiliki identitas lokasi dan prakiraan yang sesuai.');
        }

        $zone = $this->localZone($location['timezone'] ?? null, $adm4);
        $utc = new DateTimeZone('UTC');
        $forecasts = [];
        foreach ($groups as $group) {
            foreach ((array) data_get($group, 'cuaca', []) as $periods) {
                if (! is_array($periods)) {
                    continue;
                }
                foreach ($periods as $period) {
                    if (! is_array($period)) {
                        continue;
                    }
                    $localValue = $period['local_datetime'] ?? null;
                    $localTime = $this->parseTimestamp($localValue, $zone);
                    $time = $this->parseTimestamp($period['utc_datetime'] ?? null, $utc)
                        ?? $this->parseTimestamp($period['datetime'] ?? null)
                        ?? $localTime;
                    if ($time === null) {
                        continue;
                    }

                    $analysis = $this->parseTimestamp($period['analysis_date'] ?? null, $utc);
                    $displayTime = $localTime?->getTimestamp() === $time->getTimestamp()
                        ? trim($localValue)
                        : $time->format(DATE_ATOM);
                    $forecasts[] = [
                        'time' => $time->getTimestamp(),
                        'updated_at' => $analysis?->setTimezone($utc)->format(DATE_ATOM),
                        'period' => $this->normalize($period, $displayTime, $analysis === null ? null : trim($period['analysis_date'])),
                    ];
                }
            }
        }

        usort($forecasts, fn (array $left, array $right) => $left['time'] <=> $right['time']);

        return [
            'location' => implode(', ', array_filter([
                data_get($location, 'desa'),
                data_get($location, 'kecamatan'),
                data_get($location, 'kotkab'),
                data_get($location, 'provinsi'),
            ])),
            'fetched_at' => now()->toIso8601String(),
            'periods' => $forecasts,
        ];
    }

    private function evaluate(mixed $snapshot, string $adm4, DateTimeInterface $checkedAt): array
    {
        if (! is_array($snapshot) || ! is_string($snapshot['location'] ?? null)
            || ! is_string($snapshot['fetched_at'] ?? null) || ! is_array($snapshot['periods'] ?? null)) {
            return $this->unavailable('Data prakiraan BMKG belum dapat diverifikasi.', $checkedAt);
        }

        // The provider publishes whole seconds. A fractional request instant is already past its current second.
        $firstEligibleSecond = $checkedAt->getTimestamp() + (int) ($checkedAt->format('u') !== '000000');
        $eligible = [];
        foreach ($snapshot['periods'] as $entry) {
            if (! is_array($entry) || ! is_int($entry['time'] ?? null) || ! is_array($entry['period'] ?? null)
                || ! array_key_exists('updated_at', $entry) || ($entry['updated_at'] !== null && ! is_string($entry['updated_at']))) {
                return $this->unavailable('Data prakiraan BMKG belum dapat diverifikasi.', $checkedAt);
            }
            if ($entry['time'] >= $firstEligibleSecond && count($eligible) < 8) {
                $entry['period']['utc_datetime'] = gmdate('Y-m-d\TH:i:s\Z', $entry['time']);
                $eligible[] = $entry;
            }
        }

        $source = [
            'source_url' => self::ENDPOINT.'/'.$adm4,
            'location' => $snapshot['location'],
            'administrative_code' => $adm4,
            'fetched_at' => $snapshot['fetched_at'],
            'checked_at' => $checkedAt->format(DATE_ATOM),
        ];
        if ($eligible === []) {
            return $source + $this->unavailable('Tidak ada periode prakiraan BMKG yang masih dapat digunakan saat ini.', $checkedAt);
        }

        return [
            'data_type' => 'actual',
            'status' => 'available',
            'source' => 'BMKG',
            'message' => 'Prakiraan wilayah administrasi, bukan pengukuran di alamat rumah.',
            'attribution' => 'Prakiraan BMKG 3 hari, 8 interval per hari; pembaruan sumber dua kali sehari.',
            'updated_at' => $eligible[0]['updated_at'],
            'current' => $eligible[0]['period'],
            'forecasts' => array_column($eligible, 'period'),
        ] + $source;
    }

    private function normalize(array $forecast, string $displayTime, ?string $analysisDate): array
    {
        return [
            'local_datetime' => $displayTime,
            'temperature' => is_numeric(data_get($forecast, 't')) ? (float) data_get($forecast, 't') : null,
            'condition' => data_get($forecast, 'weather_desc'),
            'humidity' => is_numeric(data_get($forecast, 'hu')) ? (int) data_get($forecast, 'hu') : null,
            'rain_mm' => is_numeric(data_get($forecast, 'tp')) ? (float) data_get($forecast, 'tp') : null,
            'wind_kmh' => is_numeric(data_get($forecast, 'ws')) ? (float) data_get($forecast, 'ws') : null,
            'wind_direction' => data_get($forecast, 'wd'),
            'analysis_date' => $analysisDate,
        ];
    }

    private function localZone(mixed $offset, string $adm4): ?DateTimeZone
    {
        if ($offset === null && $adm4 === self::PADANG_ADM4) {
            return new DateTimeZone('+07:00');
        }
        if (in_array($offset, ['Asia/Jakarta', 'Asia/Pontianak', 'Asia/Makassar', 'Asia/Jayapura'], true)) {
            return new DateTimeZone($offset);
        }
        if (! is_string($offset) || ! preg_match('/\A\+(0[789]):?00\z/', trim($offset), $matches)) {
            return null;
        }

        return new DateTimeZone('+'.$matches[1].':00');
    }

    private function parseTimestamp(mixed $value, ?DateTimeZone $defaultZone = null): ?DateTimeImmutable
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);
        $profile = '/\A(?!0000)\d{4}-\d{2}-\d{2}[T ](?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(?<offset>Z|[+-](?:(?:0\d|1[0-3]):[0-5]\d|14:00))?\z/';
        if (! preg_match($profile, $value, $matches) || ($matches['offset'] ?? null) === '-00:00') {
            return null;
        }
        $hasOffset = isset($matches['offset']);
        if (! $hasOffset && $defaultZone === null) {
            return null;
        }
        $format = '!Y-m-d\TH:i:s'.($hasOffset ? 'P' : '');
        $timestamp = DateTimeImmutable::createFromFormat($format, str_replace(' ', 'T', $value), $defaultZone);

        return $timestamp === false || DateTimeImmutable::getLastErrors() !== false ? null : $timestamp;
    }

    private function unavailable(string $message, ?DateTimeInterface $checkedAt): array
    {
        return [
            'data_type' => 'unavailable',
            'status' => 'unavailable',
            'source' => 'BMKG',
            'source_url' => self::ENDPOINT,
            'attribution' => 'Sumber prakiraan wilayah administrasi: BMKG.',
            'message' => $message,
            'location' => null,
            'administrative_code' => null,
            'updated_at' => null,
            'fetched_at' => null,
            'checked_at' => ($checkedAt ?? now())->format(DATE_ATOM),
            'current' => null,
            'forecasts' => [],
        ];
    }
}
