<?php

namespace App\Services;

use App\Models\AiDetection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class FloodDetectionService
{
    public function summary(): array
    {
        try {
            $latest = $this->effectiveObservation($this->query());
        } catch (QueryException $exception) {
            Log::warning('Flood AI summary database query failed', ['exception' => $exception::class]);

            return $this->databaseUnavailable();
        }

        return $this->summarize($latest);
    }

    public function feed(?int $cameraId = null): array
    {
        try {
            $query = $this->query()->when($cameraId !== null, fn ($query) => $query->where('camera_source_id', $cameraId));
            $observations = (clone $query)->limit(30)->get();
            $latest = $this->effectiveObservation($query);
        } catch (QueryException $exception) {
            Log::warning('Flood AI feed database query failed', ['exception' => $exception::class]);

            return [
                ...$this->databaseUnavailable(),
                'observations' => [],
            ];
        }

        return [
            ...$this->summarize($latest),
            'observations' => $observations->map(fn (AiDetection $detection) => $this->serialize($detection))->values(),
        ];
    }

    private function effectiveObservation(Builder $query): ?AiDetection
    {
        $query->where(fn (Builder $verdict) => $verdict->whereNull('verification_status')->orWhere('verification_status', '<>', 'rejected'));
        $latest = (clone $query)->first();
        $staleAfter = max(1, (int) config('services.flood_ai.stale_after_minutes', 5));
        if ($latest === null || $this->isFresh($latest, $staleAfter)) {
            return $latest;
        }

        $now = now();

        return $query->where('observed_at', '<=', $now)
            ->where(function (Builder $windows) use ($now, $staleAfter): void {
                $windows->where(fn (Builder $actual) => $actual->where('is_simulation', false)
                    ->where('observed_at', '>=', $now->copy()->subMinutes($staleAfter)))
                    ->orWhere(fn (Builder $simulation) => $simulation->where('is_simulation', true)
                        ->where('observed_at', '>=', $now->copy()->subSeconds(config('flood.fresh_seconds'))));
            })->first() ?? $latest;
    }

    private function query()
    {
        return AiDetection::query()
            ->with('camera:id,name,location,is_enabled')
            ->whereHas('camera', fn ($query) => $query->where('is_enabled', true))
            ->whereNotNull('observed_at')
            ->latest('observed_at')
            ->latest('id');
    }

    private function summarize(?AiDetection $latest): array
    {
        $configured = is_string(config('services.flood_ai.ingest_token'))
            && strlen(trim((string) config('services.flood_ai.ingest_token'))) >= 32;
        $staleAfter = max(1, (int) config('services.flood_ai.stale_after_minutes', 5));
        $isFresh = $latest !== null && $this->isFresh($latest, $staleAfter);

        $serviceStatus = ! $configured
            ? 'not_configured'
            : ($latest === null ? 'waiting' : ($isFresh ? 'receiving' : 'stale'));

        $message = match ($serviceStatus) {
            'not_configured' => 'Layanan AI belum dikonfigurasi pada server.',
            'waiting' => 'Menunggu observasi pertama dari layanan AI.',
            'stale' => 'Observasi terakhir sudah kedaluwarsa; status banjir saat ini tidak diketahui.',
            default => 'Observasi terbaru diterima dari layanan AI. Hasil ini bukan peringatan resmi dan menunggu tinjauan petugas.',
        };
        if ($latest?->is_simulation && $serviceStatus === 'receiving') {
            $message = 'SIMULASI webcam: status dievaluasi otomatis oleh server. Bukan peringatan resmi BPBD.';
        }

        return [
            'service_status' => $serviceStatus,
            'status' => $isFresh && $configured ? $latest->risk_status : 'unknown',
            'is_simulation' => $latest?->is_simulation ?? (bool) config('flood.camera_id'),
            'is_stale' => ! $isFresh,
            'data_type' => $latest === null ? 'unavailable' : 'database',
            'source' => 'SiagaNow AI Flood Detection',
            'message' => $message,
            'stale_after_minutes' => $staleAfter,
            'updated_at' => $latest?->observed_at?->toIso8601String(),
            'latest_observation' => $latest ? $this->serialize($latest) : null,
        ];
    }

    private function databaseUnavailable(): array
    {
        return [
            'service_status' => 'unavailable',
            'status' => 'unknown',
            'is_stale' => true,
            'data_type' => 'unavailable',
            'source' => 'SiagaNow AI Flood Detection',
            'message' => 'Data AI belum dapat dibaca dari database. Status banjir tidak diketahui.',
            'stale_after_minutes' => max(1, (int) config('services.flood_ai.stale_after_minutes', 5)),
            'updated_at' => null,
            'latest_observation' => null,
        ];
    }

    private function serialize(AiDetection $detection): array
    {
        $staleAfter = max(1, (int) config('services.flood_ai.stale_after_minutes', 5));
        $isFresh = $this->isFresh($detection, $staleAfter);
        $isEffective = $isFresh && $detection->verification_status !== 'rejected';

        return [
            'id' => $detection->id,
            'camera' => $detection->camera ? [
                'id' => $detection->camera->id,
                'name' => $detection->camera->name,
                'location' => $detection->camera->location,
            ] : null,
            // A stale model result is historical only; it must never imply Normal now.
            'status' => $isEffective ? $detection->risk_status : 'unknown',
            'observed_status' => $detection->risk_status,
            'confidence' => $detection->confidence,
            'water_level_cm' => $isEffective ? $detection->water_level_cm : null,
            'observed_water_level_cm' => $detection->water_level_cm,
            'is_simulation' => $detection->is_simulation,
            'model_name' => $detection->model_name,
            'model_version' => $detection->model_version,
            'observed_at' => $detection->observed_at?->toIso8601String(),
            'received_at' => $detection->created_at?->toIso8601String(),
            'verification_status' => $detection->verification_status,
            'verified_at' => $detection->verified_at?->toIso8601String(),
            'is_stale' => ! $isFresh,
            'source' => 'SiagaNow AI Flood Detection',
        ];
    }

    private function isFresh(AiDetection $detection, int $staleAfterMinutes): bool
    {
        $observedAt = $detection->observed_at;

        if ($detection->is_simulation) {
            return $observedAt !== null && $observedAt->lessThanOrEqualTo(now())
                && $observedAt->greaterThanOrEqualTo(now()->subSeconds(config('flood.fresh_seconds')));
        }

        return $observedAt !== null
            && $observedAt->lessThanOrEqualTo(now())
            && $observedAt->greaterThanOrEqualTo(now()->subMinutes($staleAfterMinutes));
    }
}
