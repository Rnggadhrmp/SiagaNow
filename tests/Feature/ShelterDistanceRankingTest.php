<?php

namespace Tests\Feature;

use App\Models\Shelter;
use App\Services\ShelterDistanceRanking;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ShelterDistanceRankingTest extends TestCase
{
    use RefreshDatabase;

    public function test_nearest_at_position_21_is_returned_before_limiting(): void
    {
        config(['siaganow.demo_mode' => false]);
        for ($i = 1; $i <= 20; $i++) {
            $this->shelter('Fixture '.$i, $i, 1);
        }
        $closest = $this->shelter('Fixture nearest', 0, 0);
        $response = $this->getJson('/api/shelters?latitude=0&longitude=0')->assertOk();
        if ($path = getenv('IMP_SHELTER_EVIDENCE')) {
            file_put_contents($path, json_encode([
                'nearest' => $closest->id, 'http' => $response->getStatusCode(),
                'returned' => $response->json('data'), 'data_type' => $response->json('data_type'),
            ], JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
        }
        $response->assertJsonCount(20, 'data')
            ->assertJsonPath('data.0.id', $closest->id)
            ->assertJsonPath('data.0.distance_km', 0);
    }

    public function test_ranked_filters_keep_existing_statuses_and_ties_are_deterministic(): void
    {
        config(['siaganow.demo_mode' => false]);
        $closed = $this->shelter('Match closed', -0.1, 0, ['status' => 'closed', 'capacity' => 0]);
        $unknown = $this->shelter('Other name', 0.1, 0, ['address' => 'Match address', 'status' => 'unknown']);
        $this->shelter('Match unverified', 0, 0, ['verified_at' => null]);
        $this->shelter('Match missing', null, 0);
        $this->shelter('Match out of bounds', 91, 0);
        DB::table('shelters')->where('name', 'Match out of bounds')->update(['longitude' => 'invalid-coordinate']);
        $this->shelter('Excluded by name', 0, 0);

        for ($i = 0; $i < 2; $i++) {
            $this->getJson('/api/shelters?q=Match&latitude=0&longitude=0')->assertOk()
                ->assertJsonCount(2, 'data')->assertJsonPath('data.0.id', $closed->id)
                ->assertJsonPath('data.1.id', $unknown->id)->assertJsonPath('data.0.distance_km', 11.12)
                ->assertJsonPath('data.1.distance_km', 11.12)->assertJsonPath('data.0.capacity', 0)
                ->assertJsonPath('data.0.status', 'closed')->assertJsonPath('data.1.status', 'unknown');
        }
        $this->getJson('/api/shelters?q=Match')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonMissingPath('data.0.distance_km');
    }

    #[DataProvider('invalidOrigins')]
    public function test_invalid_location_is_rejected(array $params, string $field): void
    {
        $this->getJson('/api/shelters?'.http_build_query($params))->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }

    public static function invalidOrigins(): array
    {
        return [
            'missing latitude' => [['longitude' => 0], 'latitude'],
            'missing longitude' => [['latitude' => 0], 'longitude'],
            'empty pair' => [['latitude' => '', 'longitude' => ''], 'latitude'],
            'empty latitude' => [['latitude' => '', 'longitude' => 2], 'latitude'],
            'array' => [['latitude' => [0], 'longitude' => 0], 'latitude'],
            'not numeric' => [['latitude' => 'not-a-number', 'longitude' => 0], 'latitude'],
            'NaN' => [['latitude' => 'NaN', 'longitude' => 0], 'latitude'],
            'overflow' => [['latitude' => '1e9999', 'longitude' => 0], 'latitude'],
            'out of range latitude' => [['latitude' => 91, 'longitude' => 0], 'latitude'],
            'out of range longitude' => [['latitude' => 0, 'longitude' => -181], 'longitude'],
        ];
    }

    #[DataProvider('distances')]
    public function test_great_circle_distance(array $coordinates, float $expected, float $tolerance = 0.00001): void
    {
        $this->assertEqualsWithDelta($expected, app(ShelterDistanceRanking::class)->distanceKm(...$coordinates), $tolerance);
    }

    public static function distances(): array
    {
        return [
            'identical origin zero' => [[0, 0, 0, 0], 0.0],
            'negative short distance' => [[-20, -30, -20.001, -30], 0.111195],
            'dateline neighbors' => [[0, 179.9, 0, -179.9], 22.239016],
            'same point on longitude seam' => [[0, -180, 0, 180], 0.0],
            'same point at pole' => [[90, 0, 90, 121], 0.0],
            'near pole' => [[89.9, 0, 89.9, 90], 15.725355],
            'near antipodes' => [[0, 0, 0, 179.999999], 20015.114442, 0.001],
        ];
    }

    public function test_ranked_empty_and_storage_failure_are_distinct_without_leaking_inputs(): void
    {
        config(['siaganow.demo_mode' => true]);
        $this->getJson('/api/shelters')->assertOk()->assertJsonPath('data_type', 'simulation');
        $this->getJson('/api/shelters?latitude=0&longitude=0')->assertOk()
            ->assertJsonPath('data_type', 'database')->assertJsonCount(0, 'data');
        Log::spy();
        DB::connection()->beforeExecuting(function (string $sql): void {
            if (str_contains($sql, 'shelters')) {
                throw new QueryException('sqlite', 'synthetic SQL', ['private-search'], new \RuntimeException('private-query'));
            }
        });
        $this->getJson('/api/shelters?q=private-search&latitude=12.345678&longitude=67.89')->assertServiceUnavailable()
            ->assertJsonPath('data_type', 'unavailable')->assertJsonCount(0, 'data')
            ->assertDontSee('12.345678')->assertDontSee('private-search')->assertDontSee('private-query');
        Log::shouldHaveReceived('warning')->once()->with('Shelter search database query failed', ['reason' => 'search_unavailable']);
    }

    #[DataProvider('populations')]
    public function test_global_top_k_on_synthetic_populations(int $count): void
    {
        config(['siaganow.demo_mode' => false]);
        for ($first = 1; $first <= $count; $first += 200) {
            $rows = [];
            for ($i = $first; $i <= min($count, $first + 199); $i++) {
                $rows[] = ['name' => 'Synthetic fixture', 'latitude' => ($count - $i) / 1000,
                    'longitude' => 0, 'verified_at' => '2026-01-01 00:00:00'];
            }
            DB::table('shelters')->insert($rows);
        }
        $queries = 0;
        DB::listen(function ($query) use (&$queries): void {
            if (str_contains($query->sql, 'shelters')) {
                $queries++;
                $this->assertSame([], array_filter($query->bindings, fn ($binding) => is_numeric($binding) && (float) $binding === 0.00001));
            }
        });
        memory_reset_peak_usage();
        $allocated = memory_get_usage();
        $start = hrtime(true);
        $response = $this->getJson('/api/shelters?latitude=0.00001&longitude=0')->assertOk();
        $elapsed = (hrtime(true) - $start) / 1e6;
        $peakDelta = memory_get_peak_usage() - $allocated;
        $ids = array_column($response->json('data'), 'id');
        $this->assertSame(range($count, $count - 19), $ids);
        $this->assertSame(intdiv($count, 500) + 1, $queries);
        if ($path = getenv('IMP_SHELTER_PERFORMANCE')) {
            file_put_contents($path, json_encode([
                'candidates' => $count, 'queries' => $queries, 'elapsed_ms' => round($elapsed, 3),
                'php_peak_delta_bytes' => $peakDelta, 'returned_ids' => $ids,
                'first_distance_km' => $response->json('data.0.distance_km'),
            ], JSON_THROW_ON_ERROR)."\n", FILE_APPEND | LOCK_EX);
        }
    }

    public static function populations(): array
    {
        return [[21], [100], [1000], [10000]];
    }

    private function shelter(string $name, ?float $latitude, ?float $longitude, array $options = []): Shelter
    {
        return Shelter::create($options + [
            'name' => $name, 'address' => 'Fixture', 'latitude' => $latitude, 'longitude' => $longitude,
            'verified_at' => now(), 'status' => 'open', 'source' => 'Sumber sintetis',
        ]);
    }
}
