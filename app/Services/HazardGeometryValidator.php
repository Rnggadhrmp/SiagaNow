<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use JsonException;
use stdClass;

final class HazardGeometryValidator
{
    private const MAX_BYTES = 65_536;
    private const MAX_POLYGONS = 16;
    private const MAX_RINGS = 32;
    private const MAX_POSITIONS = 1024;
    private const MAX_TOPOLOGY_CHECKS = 150_000;
    private const EPSILON = 1e-9;

    private int $checks = 0;

    public function validate(string $json): array
    {
        $this->checks = 0;
        if (strlen($json) > self::MAX_BYTES) {
            $this->reject('GeoJSON zona maksimal 64 KiB.');
        }

        try {
            $geometry = json_decode($json, false, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->reject('Gunakan JSON yang valid dengan kedalaman maksimal 32.');
        }

        if (! $geometry instanceof stdClass || ! in_array($geometry->type ?? null, ['Polygon', 'MultiPolygon'], true)) {
            $this->reject('Masukkan objek geometri GeoJSON bertipe Polygon atau MultiPolygon.');
        }
        if (property_exists($geometry, 'crs')) {
            $this->reject('Gunakan koordinat WGS 84 dengan urutan bujur, lintang tanpa properti crs.');
        }
        if (! is_array($geometry->coordinates ?? null)) {
            $this->reject('Properti coordinates harus berupa array sesuai tipe geometri.');
        }

        $parts = $geometry->type === 'Polygon' ? [$geometry->coordinates] : $geometry->coordinates;
        if ($parts === [] || count($parts) > self::MAX_POLYGONS) {
            $this->reject('GeoJSON harus memuat 1 sampai 16 poligon.');
        }

        $polygons = [];
        $positions = 0;
        $rings = 0;
        $dimensions = null;
        $onWestSeam = false;
        $onEastSeam = false;
        foreach ($parts as $polygon) {
            if (! is_array($polygon) || $polygon === []) {
                $this->reject('Polygon harus memuat minimal satu cincin.');
            }
            $rings += count($polygon);
            if ($rings > self::MAX_RINGS) {
                $this->reject('GeoJSON zona maksimal 32 cincin.');
            }

            $verticesByRing = [];
            foreach ($polygon as $ring) {
                if (! is_array($ring) || count($ring) < 4) {
                    $this->reject('Setiap cincin harus berisi minimal empat posisi termasuk posisi penutup.');
                }
                $positions += count($ring);
                if ($positions > self::MAX_POSITIONS) {
                    $this->reject('GeoJSON zona maksimal 1024 posisi termasuk posisi penutup.');
                }

                foreach ($ring as $position) {
                    $this->validatePosition($position, $dimensions);
                }
                if ($ring[0] != $ring[array_key_last($ring)]) {
                    $this->reject('Posisi awal dan akhir cincin harus sama.');
                }

                // The topology calculation uses the cyclic vertices. Retain original coordinates for storage.
                $vertices = array_slice($ring, 0, -1);
                $bounds = $this->bounds($vertices);
                if ($bounds[2] - $bounds[0] >= 180) {
                    $this->reject('Cincin tidak boleh melintasi antimeridian atau memiliki rentang bujur 180° atau lebih.');
                }
                $onWestSeam = $onWestSeam || $bounds[0] == -180;
                $onEastSeam = $onEastSeam || $bounds[2] == 180;
                $verticesByRing[] = ['points' => $vertices, 'bounds' => $bounds];
            }
            $polygons[] = $verticesByRing;
        }

        if ($onWestSeam && $onEastSeam) {
            $this->reject('Simpan bagian yang menyentuh kedua sisi antimeridian sebagai zona terpisah.');
        }

        // Additional members are retained, but the whole object must be serializable as JSON.
        try {
            json_encode($geometry, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->reject('GeoJSON hanya dapat menyimpan nilai JSON yang dapat direpresentasikan.');
        }

        foreach ($polygons as $polygon) {
            $this->validatePolygon($polygon);
        }
        $this->validateComponents($polygons);

        return (array) $geometry;
    }

    private function validatePosition(mixed $position, ?int &$dimensions): void
    {
        if (! is_array($position) || ! in_array(count($position), [2, 3], true)) {
            $this->reject('Gunakan posisi [bujur, lintang] atau [bujur, lintang, elevasi].');
        }
        $dimensions ??= count($position);
        if (count($position) !== $dimensions) {
            $this->reject('Dimensi setiap posisi harus sama dalam satu geometri.');
        }

        foreach ($position as $value) {
            if ((! is_int($value) && ! is_float($value)) || ! is_finite($value)) {
                $this->reject('Setiap koordinat harus berupa angka JSON yang terbatas.');
            }
        }
        [$longitude, $latitude] = $position;
        if (abs($longitude) > 180 || abs($latitude) > 90) {
            $this->reject('Gunakan urutan bujur, lintang dengan bujur -180 sampai 180 dan lintang -90 sampai 90.');
        }
        if (abs($latitude) == 90) {
            $this->reject('Posisi pada kutub tidak didukung untuk zona ini.');
        }
    }

    private function validatePolygon(array $rings): void
    {
        foreach ($rings as $ring) {
            $this->validateRing($ring['points']);
        }

        $exterior = $rings[0];
        for ($i = 1; $i < count($rings); $i++) {
            $hole = $rings[$i];
            if ($this->ringsTouch($exterior, $hole) || ! $this->inside($hole['points'][0], $exterior)) {
                $this->reject('Lubang harus seluruhnya di dalam cincin luar tanpa menyentuh batasnya.');
            }
            for ($j = 1; $j < $i; $j++) {
                $other = $rings[$j];
                if ($this->ringsTouch($hole, $other)
                    || $this->inside($hole['points'][0], $other)
                    || $this->inside($other['points'][0], $hole)) {
                    $this->reject('Lubang tidak boleh bersentuhan, bertumpang tindih, atau berada di dalam lubang lain.');
                }
            }
        }
    }

    private function validateRing(array $points): void
    {
        $size = count($points);
        $origin = $points[0];
        $twiceArea = 0.0;
        $perimeter = 0.0;
        foreach ($points as $i => $current) {
            $next = $points[($i + 1) % $size];
            $previous = $points[($i + $size - 1) % $size];
            $dx = $next[0] - $current[0];
            $dy = $next[1] - $current[1];
            if (max(abs($dx), abs($dy)) <= self::EPSILON) {
                $this->reject('Dua posisi berurutan pada cincin harus berbeda dan tidak terlalu dekat.');
            }
            $perimeter += hypot($dx, $dy);
            $twiceArea += $this->cross($origin, $current, $next);

            if ($this->side($previous, $current, $next) === 0
                && ($previous[0] - $current[0]) * $dx + ($previous[1] - $current[1]) * $dy > 0) {
                $this->reject('Sisi cincin tidak boleh berbalik atau bertumpang tindih.');
            }
        }

        // A nonadjacent contact includes repeated nonconsecutive vertices.
        foreach ($points as $i => $first) {
            for ($j = $i + 2; $j < $size; $j++) {
                if ($i === 0 && $j === $size - 1) {
                    continue;
                }

                if ($this->segmentsTouch($first, $points[$i + 1], $points[$j], $points[($j + 1) % $size])) {
                    $this->reject('Cincin tidak boleh memotong atau menyentuh dirinya sendiri.');
                }
            }
        }
        if (abs($twiceArea) <= self::EPSILON * $perimeter) {
            $this->reject('Cincin harus memiliki luas dan minimal tiga titik yang tidak segaris.');
        }
    }

    private function validateComponents(array $polygons): void
    {
        foreach ($polygons as $i => $polygon) {
            for ($j = 0; $j < $i; $j++) {
                $other = $polygons[$j];
                if (! $this->boundsOverlap($polygon[0]['bounds'], $other[0]['bounds'])) {
                    continue;
                }
                foreach ($polygon as $ring) {
                    foreach ($other as $otherRing) {
                        if ($this->ringsTouch($ring, $otherRing)) {
                            $this->reject('Batas komponen MultiPolygon tidak boleh bersentuhan atau berpotongan.');
                        }
                    }
                }

                if ($this->insideFilledArea($polygon[0]['points'][0], $other)
                    || $this->insideFilledArea($other[0]['points'][0], $polygon)) {
                    $this->reject('Area komponen MultiPolygon tidak boleh bertumpang tindih.');
                }
            }
        }
    }

    private function insideFilledArea(array $point, array $polygon): bool
    {
        if (! $this->inside($point, $polygon[0])) {
            return false;
        }
        for ($i = 1; $i < count($polygon); $i++) {
            if ($this->inside($point, $polygon[$i])) {
                return false;
            }
        }

        return true;
    }

    // Called only after checking that the candidate and target boundaries do not touch.
    private function inside(array $point, array $ring): bool
    {
        [$x, $y] = $point;
        if (! $this->boundsOverlap([$x, $y, $x, $y], $ring['bounds'])) {
            return false;
        }

        $inside = false;
        $previous = $ring['points'][array_key_last($ring['points'])];
        foreach ($ring['points'] as $current) {
            $this->charge();
            if (($previous[1] > $y) !== ($current[1] > $y)
                && $x < $previous[0] + ($y - $previous[1]) * ($current[0] - $previous[0]) / ($current[1] - $previous[1])) {
                $inside = ! $inside;
            }
            $previous = $current;
        }

        return $inside;
    }

    private function ringsTouch(array $first, array $second): bool
    {
        if (! $this->boundsOverlap($first['bounds'], $second['bounds'])) {
            return false;
        }

        $a = $first['points'][array_key_last($first['points'])];
        foreach ($first['points'] as $b) {
            $c = $second['points'][array_key_last($second['points'])];
            foreach ($second['points'] as $d) {
                if ($this->segmentsTouch($a, $b, $c, $d)) {
                    return true;
                }
                $c = $d;
            }
            $a = $b;
        }

        return false;
    }

    private function segmentsTouch(array $a, array $b, array $c, array $d): bool
    {
        $this->charge();
        if (max($a[0], $b[0]) + self::EPSILON < min($c[0], $d[0])
            || max($c[0], $d[0]) + self::EPSILON < min($a[0], $b[0])
            || max($a[1], $b[1]) + self::EPSILON < min($c[1], $d[1])
            || max($c[1], $d[1]) + self::EPSILON < min($a[1], $b[1])) {
            return false;
        }

        return $this->side($a, $b, $c) * $this->side($a, $b, $d) <= 0
            && $this->side($c, $d, $a) * $this->side($c, $d, $b) <= 0;
    }

    private function side(array $a, array $b, array $point): int
    {
        $cross = $this->cross($a, $b, $point);
        $tolerance = self::EPSILON * hypot($b[0] - $a[0], $b[1] - $a[1]);

        return abs($cross) <= $tolerance ? 0 : ($cross <=> 0.0);
    }

    private function cross(array $a, array $b, array $point): float
    {
        return ($b[0] - $a[0]) * ($point[1] - $a[1]) - ($b[1] - $a[1]) * ($point[0] - $a[0]);
    }

    private function bounds(array $points): array
    {
        [$minX, $minY] = $points[0];
        $maxX = $minX;
        $maxY = $minY;
        foreach ($points as [$x, $y]) {
            $minX = min($minX, $x);
            $minY = min($minY, $y);
            $maxX = max($maxX, $x);
            $maxY = max($maxY, $y);
        }

        return [$minX, $minY, $maxX, $maxY];
    }

    private function boundsOverlap(array $a, array $b): bool
    {
        return $a[2] + self::EPSILON >= $b[0] && $b[2] + self::EPSILON >= $a[0]
            && $a[3] + self::EPSILON >= $b[1] && $b[3] + self::EPSILON >= $a[1];
    }

    private function charge(): void
    {
        if (++$this->checks > self::MAX_TOPOLOGY_CHECKS) {
            $this->reject('Geometri melebihi batas 150000 pemeriksaan topologi. Gunakan zona yang lebih sederhana.');
        }
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['area_geojson' => $message]);
    }
}
