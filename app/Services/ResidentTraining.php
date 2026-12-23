<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use UnexpectedValueException;

/** Read-only material for resident pages. Never publish it through operational feeds. */
final class ResidentTraining
{
    public function read(): ?array
    {
        if (! app()->environment('local', 'testing') || ! config('siaganow.demo_mode')) {
            return null;
        }

        // Explicit local opt-in for one reviewed dataset, outside the public tree.
        $flag = storage_path('app/private/resident-training.sha256');
        $file = dirname(base_path()).'/SIAGANOW_CONTENT/siaganow.json';
        if (! is_file($flag) || ! is_file($file)) {
            return null;
        }

        try {
            $json = file_get_contents($file);
            if (! hash_equals(trim(file_get_contents($flag)), hash('sha256', $json))) {
                return null;
            }

            return $this->project(json_decode($json, true, 64, JSON_THROW_ON_ERROR));
        } catch (\Throwable) {
            logger()->warning('Resident training material unavailable.');

            return null;
        }
    }

    private function project(array $data): ?array
    {
        $meta = $data['meta'];
        if ($meta['synthetic'] !== true || $meta['allow_external_actions'] !== false
            || $meta['environment'] !== 'exhibition' || $meta['clock_policy'] !== 'fixed'
            || $meta['timezone'] !== 'Asia/Jakarta' || $data['map']['external_navigation'] !== false) {
            return null;
        }

        $clock = CarbonImmutable::parse($meta['clock']);
        $days = $data['statistics']['period_days'];
        $events = collect($data['events'])->filter(fn ($event) =>
            CarbonImmutable::parse($event['occurred_at'])->betweenIncluded($clock->subDays($days), $clock));
        $statistics = [
            'events' => $events->count(), 'affected_people' => $events->sum('affected_people'),
            'districts' => $events->pluck('district')->unique()->count(), 'period_days' => $days,
            'provinces' => $events->isEmpty() ? 0 : 1, 'province' => $data['province'],
            'by_type' => $events->countBy('kind')->all(), 'through' => $meta['clock'],
            'source' => $meta['source'].' · '.$data['city'].' · '.$days.' hari', 'note' => $data['statistics']['note'],
            'data_type' => 'simulation',
        ];

        $stations = array_column($data['monitoring'], null, 'district');
        $risks = array_column($data['risk_checks'], null, 'district');
        $alerts = array_column($data['alerts'], null, 'id');
        $period = static fn (array $row) => [
            'temperature' => $row['temperature_c'], 'condition' => $row['condition'],
            'humidity' => $row['humidity_pct'], 'wind_kmh' => $row['wind_kmh'],
            'rain_probability_pct' => $row['rain_probability_pct'], 'rain_mm' => null,
            'local_datetime' => $row['at'] ?? null,
        ];
        $regions = [];
        foreach ($data['weather'] as $area) {
            $district = $area['district'];
            $station = $stations[$district];
            $risk = $risks[$district];
            $alert = $alerts[$risk['alert_id']] ?? null;
            if ($alert && ($alert['district'] !== $district || $alert['monitor_id'] !== $station['id']
                || CarbonImmutable::parse($alert['issued_at']) > $clock
                || CarbonImmutable::parse($alert['expires_at']) <= $clock)) {
                $alert = null;
            }
            $levels = $station['water_level_cm'] ?? [];
            $regions[$district] = [
                'district' => $district, 'site' => $station['site'],
                'soil' => $station['soil_moisture_pct'], 'water' => $levels[array_key_last($levels)] ?? null,
                'updated_at' => $station['updated_at'], 'observed_at' => $area['observed_at'],
                'events' => $events->where('district', $district)->count(),
                'summary' => $risk['summary'], 'alert' => $alert,
                'weather' => $period($area['current']) + [
                    'source' => $meta['source'], 'location' => $district.', '.$data['city'],
                    'data_type' => 'simulation', 'updated_at' => $area['observed_at'],
                ],
                'forecasts' => array_map($period, $area['forecast']),
            ];
        }

        $shelters = [];
        foreach ($data['shelters'] as $place) {
            $free = $place['capacity'] - $place['occupied'];
            if ($free < 0 || $free !== $place['available'] || $place['coordinates'] !== null) {
                throw new UnexpectedValueException('Invalid training shelter');
            }
            $shelters[] = [
                'id' => $place['id'], 'name' => $place['name'], 'district' => $place['district'],
                'address' => $data['city'].', '.$data['province'],
                'capacity' => $place['capacity'], 'occupied' => $place['occupied'], 'available' => $free,
                'remaining' => $free, 'can_navigate' => false, 'is_simulation' => true, 'verified_at' => null,
                'preview' => $place['preview'],
                'status' => $place['status'], 'facilities' => $place['facilities'],
                'is_simulated' => true, 'simulation' => true, 'updated_at' => $place['updated_at'],
                'image_path' => $place['image_slot'] ? 'images/shelters/shelter-'.$place['image_slot'].'.jpg' : null,
                'image_url' => $place['image_slot'] ? asset('images/shelters/shelter-'.$place['image_slot'].'.jpg') : null,
                'walk_minutes' => $place['id'] === 'S1' && $data['map']['destination'] === 'S1'
                    ? $data['map']['walk_minutes'] : null,
            ];
        }

        $articles = [];
        foreach ($data['articles'] as $row) {
            if ($row['channel'] !== 'Kabar Warga' || CarbonImmutable::parse($row['published_at']) > $clock) {
                continue;
            }
            $articles[] = [
                'slug' => 'kabar-warga-latihan-'.strtolower($row['id']),
                'title' => $row['title'], 'summary' => $row['summary'], 'body' => implode("\n\n", array_filter(
                    $row['paragraphs'], fn ($paragraph) => trim($paragraph) !== trim($row['summary'])
                )),
                'category' => 'Kabar Warga', 'source_name' => 'Kabar Warga · Fiksi', 'location' => $data['city'],
                'published_at' => $row['published_at'], 'is_simulation' => true,
            ];
        }
        $notifications = array_map(static function ($notice) use ($alerts) {
            $status = $alerts[$notice['target']]['status'] ?? null;

            return $notice + [
                'is_simulation' => true, 'is_read' => $notice['read'],
                'status' => $status === 'Waspada' ? 'warning' : null,
                'category' => $status ?? match ($notice['target'][0]) {
                    'S' => 'Shelter', 'U' => 'Keluarga', default => 'Laporan',
                },
            ];
        }, $data['notifications']);
        $geo = $data['geography'];
        $locations = array_merge(
            array_map(fn ($name) => $name.', '.$data['city'], $geo['other_districts']),
            array_map(fn ($name, $parent) => $name.', '.$parent.', '.$data['city'],
                array_keys($geo['subdistricts']), $geo['subdistricts']),
            $geo['regencies']
        );
        $reports = collect($data['reports'])->whereStrict('owner_id', $data['profile']['id'])
            ->map(fn ($report) => \Illuminate\Support\Arr::except($report, ['owner_id']))->values()->all();
        $family = $data['family'];
        $members = array_map(fn ($member) => \Illuminate\Support\Arr::only($member,
            ['id', 'name', 'relation', 'last_checkin', 'message', 'safety_status', 'expires_at']), $family['members']);

        return [
            'synthetic' => true, 'clock' => $meta['clock'], 'city' => $data['city'],
            'district' => $data['profile']['district'], 'regions' => $regions, 'statistics' => $statistics,
            'shelters' => $shelters, 'articles' => $articles, 'notifications' => $notifications,
            'centroids' => $geo['centroids'], 'locations' => $locations, 'source' => $meta['source'],
            'reports' => $reports, 'preparedness' => $data['preparedness'],
            'family' => ['owner_id' => $family['owner_id'], 'name' => $family['name'], 'meeting_point' => $family['meeting_point'],
                'notice' => $family['notice'], 'members' => $members],
        ];
    }

    /** Unsaved articles can use the normal card and detail views without joining the official catalog. */
    public function articles(): \Illuminate\Support\Collection
    {
        return collect($this->read()['articles'] ?? [])->map(function ($attributes, $index) {
            $article = new \App\Models\NewsArticle($attributes);
            // Keep the scenario's WIB offset across Eloquent's date cast.
            $article->setRawAttributes($attributes);
            $article->id = -1 - $index;

            return $article;
        });
    }

    public function newsPage($query, int $size, string $category = 'semua'): \Illuminate\Pagination\LengthAwarePaginator
    {
        $page = \Illuminate\Pagination\Paginator::resolveCurrentPage();
        $offset = ($page - 1) * $size;
        $examples = in_array($category, ['semua', 'kabar-warga'], true) ? $this->articles() : collect();
        $rows = $examples->slice($offset, $size)->values();
        $total = $examples->count();
        if ($category !== 'kabar-warga') {
            $total += (clone $query)->count();
            $rows = $rows->concat($query->skip(max(0, $offset - $examples->count()))
                ->take($size - $rows->count())->get());
        }

        return new \Illuminate\Pagination\LengthAwarePaginator($rows, $total, $size, $page, [
            'path' => request()->url(),
        ]);
    }
}
