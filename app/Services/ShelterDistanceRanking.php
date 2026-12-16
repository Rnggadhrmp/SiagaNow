<?php

namespace App\Services;

use App\Models\Shelter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use SplPriorityQueue;

final class ShelterDistanceRanking
{
    public const LIMIT = 20;

    private const CHUNK_SIZE = 500;
    private const EARTH_RADIUS_KM = 6371.0088;

    public static function validCoordinate(mixed $value, int $axisLimit): bool
    {
        return is_numeric($value) && is_finite((float) $value) && abs((float) $value) <= $axisLimit;
    }

    public function nearest(Builder $candidates, float $latitude, float $longitude): Collection
    {
        // The maximum priority is the worst current match (greatest distance, then greatest ID).
        $best = new SplPriorityQueue;
        $best->setExtractFlags(SplPriorityQueue::EXTR_BOTH);
        foreach ($candidates->lazyById(self::CHUNK_SIZE) as $shelter) {
            $lat = $shelter->getRawOriginal('latitude');
            $lon = $shelter->getRawOriginal('longitude');
            if (! self::validCoordinate($lat, 90) || ! self::validCoordinate($lon, 180)) {
                continue;
            }

            $distance = $this->distanceKm($latitude, $longitude, (float) $lat, (float) $lon);
            $priority = [$distance, (int) $shelter->getKey()];
            if ($best->count() === self::LIMIT) {
                if ($priority >= $best->top()['priority']) {
                    continue;
                }
                $best->extract();
            }
            $best->insert($shelter, $priority);
        }

        $ranked = [];
        while (! $best->isEmpty()) {
            $entry = $best->extract();
            /** @var Shelter $shelter */
            $shelter = $entry['data'];
            $shelter->setAttribute('distance_km', round($entry['priority'][0], 3));
            $ranked[] = $shelter;
        }

        return collect(array_reverse($ranked));
    }

    public function distanceKm(float $latitude, float $longitude, float $otherLatitude, float $otherLongitude): float
    {
        $deltaLongitude = $otherLongitude - $longitude;
        if ($deltaLongitude > 180) {
            $deltaLongitude -= 360;
        } elseif ($deltaLongitude < -180) {
            $deltaLongitude += 360;
        }

        $originCosine = abs($latitude) === 90.0 ? 0.0 : cos(deg2rad($latitude));
        $otherCosine = abs($otherLatitude) === 90.0 ? 0.0 : cos(deg2rad($otherLatitude));
        $haversine = sin(deg2rad($otherLatitude - $latitude) / 2) ** 2
            + $originCosine * $otherCosine * sin(deg2rad($deltaLongitude) / 2) ** 2;
        $clamped = max(0.0, min(1.0, $haversine));

        return 2 * self::EARTH_RADIUS_KM * atan2(sqrt($clamped), sqrt(1 - $clamped));
    }
}
