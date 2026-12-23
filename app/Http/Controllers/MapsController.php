<?php

namespace App\Http\Controllers;

use App\Models\DisasterEvent;
use App\Models\Shelter;
use App\Services\PublicHazardOverlay;
use App\Services\ResidentTraining;
use App\Services\ShelterDistanceRanking;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\QueryException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class MapsController extends \App\Http\Controllers\Controller
{
    private const DEMO_SHELTER_SOURCE = 'SIMULASI SiagaNow Batch 11';

    public function index(PublicHazardOverlay $overlay): View
    {
        $demoMode = (bool) config('siaganow.demo_mode');

        try {
            $demoFixture = $this->usesDemoShelterFixture();
            $shelters = $this->shelterCandidates($demoFixture)->get()->each->forMap();
            $disasterEvents = DisasterEvent::query()
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->get();
            $databaseAvailable = true;
        } catch (QueryException $exception) {
            report($exception);
            $shelters = collect();
            $disasterEvents = collect();
            $databaseAvailable = false;
        }

        $training = app(ResidentTraining::class)->read();
        $usingDemoShelters = $training === null && $demoMode && ($this->usesDemoShelterFixture() || $shelters->isEmpty());
        if ($usingDemoShelters && $shelters->isEmpty()) {
            $shelters = collect(config('siaganow.demo_shelters'))->map($this->demoDetails(...));
        }

        $hazards = $overlay->load();

        return view('maps', [
            'training' => $training,
            'shelters' => $shelters,
            'hazardZones' => $hazards['zones'],
            'hazardOverlay' => [
                'features' => $hazards['zones']->pluck('feature')->all(),
                'state' => $hazards['state'],
                'invalidGeometry' => $hazards['invalidGeometry'],
                'truncated' => $hazards['truncated'],
            ],
            'disasterEvents' => $disasterEvents,
            'demoMode' => $demoMode,
            'usingDemoShelters' => $usingDemoShelters,
            'databaseAvailable' => $databaseAvailable,
        ]);
    }

    public function hazards(PublicHazardOverlay $overlay): JsonResponse
    {
        $result = $overlay->load();

        return response()->json([
            'state' => $result['state'],
            'features' => $result['zones']->pluck('feature')->values(),
        ]);
    }

    public function search(Request $request, ShelterDistanceRanking $ranking): JsonResponse
    {
        $locationSupplied = $request->query->has('latitude') || $request->query->has('longitude');
        $rules = ['q' => ['nullable', 'string', 'max:100']];
        if ($locationSupplied) {
            $rules['latitude'] = ['bail', 'required', $this->coordinateRule('lintang', 90)];
            $rules['longitude'] = ['bail', 'required', $this->coordinateRule('bujur', 180)];
        }
        $validated = $request->validate($rules);

        $query = trim((string) ($validated['q'] ?? ''));
        $databaseAvailable = true;

        try {
            $demoFixture = $this->usesDemoShelterFixture();
            $candidates = $this->shelterCandidates($demoFixture)
                ->when($query !== '', function ($builder) use ($query) {
                    $builder->where(function ($nested) use ($query) {
                        $nested->where('name', 'like', "%{$query}%")
                            ->orWhere('address', 'like', "%{$query}%");
                    });
                });
            $shelters = $locationSupplied
                ? $ranking->nearest($candidates, (float) $validated['latitude'], (float) $validated['longitude'])
                : $candidates->limit(ShelterDistanceRanking::LIMIT)->get();
            $shelters->each->forMap();
            $usingSimulation = $shelters->isNotEmpty() && $shelters->every('is_simulation');
            if ($usingSimulation) {
                $shelters->values()->each(function (Shelter $shelter, int $index): void {
                    $shelter->setAttribute('simulation', true);
                    $shelter->setAttribute('image_url', $this->simulationShelterImageUrl($shelter->name, $index));
                });
            }
        } catch (QueryException) {
            Log::warning('Shelter search database query failed', ['reason' => 'search_unavailable']);
            $shelters = collect();
            $usingSimulation = false;
            $databaseAvailable = false;
        }

        if (! $locationSupplied && $shelters->isEmpty() && config('siaganow.demo_mode')
            && app(ResidentTraining::class)->read() === null) {
            $shelters = collect(config('siaganow.demo_shelters'))
                ->filter(fn (array $shelter) => $query === '' || str_contains(
                    mb_strtolower($shelter['name'].' '.$shelter['address']),
                    mb_strtolower($query),
                ))
                ->values()
                ->map(function (array $shelter, int $index): array {
                    $shelter['image_url'] = ! empty($shelter['image_path'])
                        ? url($shelter['image_path'])
                        : $this->simulationShelterImageUrl((string) ($shelter['name'] ?? ''), $index);

                    return $this->demoDetails($shelter);
                });
            $usingSimulation = $shelters->isNotEmpty();
        }

        return response()->json([
            'data' => $shelters,
            'message' => ! $databaseAvailable && ! $usingSimulation
                ? 'Data shelter sementara tidak tersedia. Silakan coba lagi.'
                : ($shelters->isEmpty()
                ? 'Belum ada shelter yang cocok dengan pencarian.'
                : ($usingSimulation
                    ? 'Contoh lokasi ditemukan. Data ini simulasi, bukan shelter resmi.'
                    : 'Shelter berhasil ditemukan.')),
            'data_type' => $usingSimulation ? 'simulation' : ($databaseAvailable ? 'database' : 'unavailable'),
            'source' => $usingSimulation ? 'Data Simulasi SiagaNow' : 'Database SiagaNow',
            'demo_mode' => (bool) config('siaganow.demo_mode'),
        ], ! $databaseAvailable && ! $usingSimulation ? 503 : 200);
    }

    private function demoDetails(array $place): array
    {
        return [
            ...$place, 'is_simulation' => true, 'simulation' => true, 'can_navigate' => false,
            'verified_at' => null, 'updated_at' => null, 'occupied' => null, 'remaining' => null, 'facilities' => null,
        ];
    }

    private function usesDemoShelterFixture(): bool
    {
        if (! config('siaganow.demo_mode') || ! config('siaganow.demo_fixture')
            || ! app()->environment('siaganow-demo11') || DB::getDefaultConnection() !== 'sqlite'
            || config('database.connections.sqlite.url')) {
            return false;
        }

        $root = realpath(sys_get_temp_dir().'/siaganow-demo11');
        $configured = getenv('SIAGANOW_DEMO11_ROOT');
        if ($root === false || ! is_string($configured) || realpath($configured) !== $root) {
            return false;
        }

        $marker = $root.'/.siaganow-demo11-owned';

        return is_file($marker) && ! is_link($marker) && trim((string) file_get_contents($marker)) === 'siaganow-demo11'
            && is_file($root.'/demo.sqlite')
            && realpath((string) config('database.connections.sqlite.database')) === realpath($root.'/demo.sqlite');
    }

    private function shelterCandidates(bool $demoFixture): Builder
    {
        $query = Shelter::query()->whereBetween('latitude', [-90, 90])->whereBetween('longitude', [-180, 180]);

        if (request()->attributes->has('visitor_scope')) {
            return $query->where('status', 'simulation')->whereNull('verified_at');
        }
        if ($demoFixture) {
            return $query->where('source', self::DEMO_SHELTER_SOURCE)->where('name', 'like', 'SIMULASI%');
        }

        return $query->whereNotNull('verified_at')->where(function (Builder $source): void {
            $source->whereNull('source')->orWhere('source', '<>', self::DEMO_SHELTER_SOURCE);
        });
    }

    private function simulationShelterImageUrl(string $name, int $index = 0): string
    {
        $normalized = mb_strtolower($name);
        $file = match (true) {
            str_contains($normalized, 'alfa') || str_contains($normalized, 'agus salim') || str_contains($normalized, 'padang utara') => 'shelter-alfa.jpg',
            str_contains($normalized, 'beta') || str_contains($normalized, 'kuranji') => 'shelter-beta.jpg',
            str_contains($normalized, 'gamma') || str_contains($normalized, 'unand') || str_contains($normalized, 'pauh') => 'shelter-gamma.jpg',
            default => ['shelter-alfa.jpg', 'shelter-beta.jpg', 'shelter-gamma.jpg'][$index % 3],
        };

        return url('images/shelters/'.$file);
    }

    private function coordinateRule(string $label, int $limit): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($label, $limit): void {
            if (! ShelterDistanceRanking::validCoordinate($value, $limit)) {
                $fail("Koordinat {$label} harus berupa angka antara -{$limit} dan {$limit}.");
            }
        };
    }

}
