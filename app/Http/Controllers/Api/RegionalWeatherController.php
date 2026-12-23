<?php

namespace App\Http\Controllers\Api;

use App\Services\BmkgForecastService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class RegionalWeatherController
{
    private function regions(): array
    {
        return json_decode(file_get_contents(resource_path('content/weather/regions.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function index(): JsonResponse
    {
        $rows = [];
        foreach ($this->regions() as $code => $entry) {
            $rows[] = ['code' => $code, 'name' => $entry[0]];
        }

        return response()->json(['data' => $rows])->header('Cache-Control', 'public, max-age=86400');
    }

    public function forecast(Request $request, BmkgForecastService $service): JsonResponse
    {
        $regions = $this->regions();
        $code = $request->input('code');
        if ($code === null && is_numeric($request->latitude) && is_numeric($request->longitude)) {
            $code = $this->resolve($regions, (float) $request->latitude, (float) $request->longitude);
        }
        if (! is_string($code) || ! isset($regions[$code])) {
            return response()->json(['message' => 'Lokasi belum didukung. Pilih wilayah Sumatera Barat.'], 422);
        }
        $result = $service->regional($code);

        return response()->json($result, $result['data_type'] === 'actual' ? 200 : 503)
            ->header('Cache-Control', 'no-store');
    }

    // Read only candidate polygons. Crossing parity includes islands and holes.
    // An overlap between different villages requires an explicit choice.
    private function resolve(array $regions, float $lat, float $lon): ?string
    {
        $match = null;
        $file = fopen(resource_path('content/weather/rings.ndjson'), 'rb');
        try {
            foreach ($regions as $code => [, $south, $west, $north, $east, $offset, $size]) {
                if ($lat < $south || $lat > $north || $lon < $west || $lon > $east) {
                    continue;
                }
                fseek($file, $offset);
                $rings = json_decode(fread($file, $size), true, flags: JSON_THROW_ON_ERROR);
                $inside = false;
                foreach ($rings as $ring) {
                    [$y0, $x0] = end($ring);
                    foreach ($ring as [$y, $x]) {
                        if (($y > $lat) !== ($y0 > $lat) && $lon < $x + ($lat - $y) * ($x0 - $x) / ($y0 - $y)) {
                            $inside = ! $inside;
                        }
                        [$y0, $x0] = [$y, $x];
                    }
                }
                if ($inside) {
                    if ($match !== null) {
                        return null;
                    }
                    $match = $code;
                }
            }
        } finally {
            fclose($file);
        }

        return $match;
    }
}
