<?php

namespace App\Services;

use App\Models\HazardZone;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class PublicHazardOverlay
{
    public const MAX_CANDIDATES = 40;
    private const MAX_GEOMETRY_BYTES = 65_536;
    private const MAX_SOURCE_URL_BYTES = 2048;

    public function __construct(private readonly HazardGeometryValidator $geometry) {}

    public function load(): array
    {
        $query = HazardZone::query()->whereNotNull('verified_at')->orderBy('id');
        // Bound large legacy columns before transferring them to PHP.
        $length = $query->getConnection()->getDriverName() === 'sqlite'
            ? 'length(CAST(%s AS BLOB))'
            : 'octet_length(%s)';

        try {
            $query->select('id', 'verified_at');
            foreach (['name', 'hazard_type', 'severity', 'source'] as $column) {
                $query->selectRaw('CASE WHEN '.sprintf($length, $column)." <= 1020 THEN {$column} END AS {$column}");
            }
            $candidates = $query
                ->selectRaw('CASE WHEN '.sprintf($length, 'area_geojson').' <= ? THEN area_geojson END AS area_geojson', [self::MAX_GEOMETRY_BYTES])
                ->selectRaw('CASE WHEN '.sprintf($length, 'source_url').' <= ? THEN source_url END AS source_url', [self::MAX_SOURCE_URL_BYTES])
                ->limit(self::MAX_CANDIDATES + 1)
                ->get();
        } catch (QueryException) {
            Log::warning('Public hazard overlay data unavailable');

            return ['zones' => collect(), 'state' => 'unavailable', 'invalidGeometry' => false, 'truncated' => false];
        }

        $zones = collect();
        $invalidGeometry = false;
        $truncated = $candidates->count() > self::MAX_CANDIDATES;
        foreach ($candidates->take(self::MAX_CANDIDATES) as $zone) {
            try {
                $geometry = $this->geometry->validate($zone->getRawOriginal('area_geojson') ?? '');
            } catch (ValidationException) {
                $invalidGeometry = true;
                continue;
            }

            $url = Validator::make(['url' => $zone->source_url], ['url' => 'required|url:http,https'])->passes()
                ? $zone->source_url : null;
            $zones->push((object) [
                'id' => $zone->id,
                'feature' => [
                    'type' => 'Feature',
                    'id' => $zone->id,
                    'geometry' => ['type' => $geometry['type'], 'coordinates' => $geometry['coordinates']],
                    'properties' => [
                        'name' => $zone->name,
                        'hazardType' => $zone->hazard_type,
                        'severity' => $zone->severity,
                        'source' => $zone->source,
                        'sourceUrl' => $url,
                        'verifiedAt' => $zone->verified_at->toIso8601String(),
                    ],
                ],
            ]);
        }

        $state = $invalidGeometry || $truncated ? 'partial' : ($zones->isEmpty() ? 'empty' : 'available');

        return compact('zones', 'state', 'invalidGeometry', 'truncated');
    }
}
