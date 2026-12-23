<?php

namespace App\Services;

use App\Models\AdminAlert;
use App\Models\AdminAuditLog;
use App\Models\AffectedRoad;
use App\Models\HazardZone;
use App\Models\Shelter;
use Closure;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use JsonException;
use RuntimeException;
use stdClass;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class VerificationRevision
{
    public const INPUT_RULES = ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'];

    private const MATERIAL_FIELDS = [
        HazardZone::class => ['name', 'hazard_type', 'severity', 'area_geojson', 'source', 'source_url'],
        Shelter::class => ['name', 'address', 'latitude', 'longitude', 'capacity', 'occupied', 'facilities', 'status', 'source', 'source_url'],
        AdminAlert::class => ['title', 'hazard_type', 'risk_level', 'affected_area', 'description',
            'area_geojson', 'source_name', 'source_url', 'starts_at', 'expires_at', 'is_simulation'],
        AffectedRoad::class => ['name', 'area_description', 'latitude', 'longitude', 'route_geojson',
            'impact_level', 'source_name', 'source_url', 'observed_at', 'is_simulation'],
    ];

    public function reviewFingerprint(Model $record, array $oldInput): ?string
    {
        // Failed edits can display unsaved input. Require a persisted view before showing review controls.
        return array_intersect(array_keys($oldInput), self::MATERIAL_FIELDS[$record::class]) === []
            ? $this->fingerprint($record)
            : null;
    }

    public function fingerprint(Model $record): string
    {
        return hash('sha256', json_encode([
            'verification-revision-v1', $record->getMorphClass(), (string) $record->getKey(), $this->content($record),
        ], JSON_THROW_ON_ERROR));
    }

    public function requireCurrent(Model $locked, string $fingerprint): void
    {
        if (! hash_equals($this->fingerprint($locked), $fingerprint)) {
            throw ValidationException::withMessages([
                'revision' => 'Data telah berubah. Muat ulang halaman dan tinjau revisi tersimpan sebelum verifikasi.',
            ]);
        }
    }

    public function withLocked(Model $record, Closure $operation): void
    {
        $connection = $record->getConnection();
        if ($connection !== (new AdminAuditLog)->getConnection()) {
            $this->mutationFailed();
        }
        try {
            $connection->transaction(function () use ($record, $operation): void {
                $operation($record->newQuery()->useWritePdo()->lockForUpdate()->findOrFail($record->getKey()));
            });
        } catch (ValidationException|ModelNotFoundException|HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable) {
            $this->mutationFailed();
        }
    }

    public function update(Request $request, Model $record, array $data, AdminAuditLogger $audit, string $action, string $summary): void
    {
        $this->withLocked($record, function (Model $locked) use ($request, $data, $audit, $action, $summary): void {
            $candidate = clone $locked;
            $candidate->fill($data);
            if ($candidate instanceof Shelter) {
                $candidate->validateCapacity();
            }
            $before = $this->content($locked);
            $after = $this->content($candidate);
            $changes = array_filter($after, fn (string $value, string $field) => $value !== $before[$field], ARRAY_FILTER_USE_BOTH);
            $locked->fill(array_intersect_key($data, $changes));
            foreach (array_intersect(array_keys($changes), ['area_geojson', 'route_geojson']) as $field) {
                if (! $locked->isDirty($field)) {
                    // The array cast can erase a raw object/list distinction during dirty checking.
                    $attributes = $locked->getAttributes();
                    $original = $locked->getRawOriginal();
                    unset($original[$field]);
                    $locked->setRawAttributes($original, true)->setRawAttributes($attributes);
                }
            }

            $simulation = ($candidate instanceof AdminAlert || $candidate instanceof AffectedRoad)
                && $candidate->is_simulation;
            $clearVerification = $changes !== [] || $simulation;
            $invalidated = $clearVerification && ($locked->verified_at !== null || $locked->verified_by !== null);
            if ($clearVerification) {
                $locked->forceFill(['verified_at' => null, 'verified_by' => null]);
            }
            if ($simulation && $locked->status === 'active') {
                $locked->status = 'draft';
                $changes['status'] = 'draft';
            }

            $this->save($locked);
            $audit->record($request, $action, $summary, $locked, [
                'changed_fields' => array_keys($changes),
                'verification_invalidated' => $invalidated,
            ], requirePersisted: true);
        });
    }

    public function save(Model $record): void
    {
        if ($record->isDirty() && ! $record->save()) {
            throw new RuntimeException('Verification mutation was not saved.');
        }
    }

    public function setVerification(Model $locked, bool $approved, int $actor): void
    {
        $locked->forceFill([
            'verified_at' => $approved ? now() : null,
            'verified_by' => $approved ? $actor : null,
        ]);
        $this->save($locked);
    }

    public function validSource(mixed $name, mixed $url): bool
    {
        return Validator::make(['name' => $name, 'url' => $url], [
            'name' => ['required', 'string'],
            'url' => ['required', 'url:http,https'],
        ])->passes();
    }

    private function content(Model $record): array
    {
        $values = [];
        $attributes = $record->getAttributes();
        foreach (self::MATERIAL_FIELDS[$record::class] as $field) {
            if (in_array($field, ['area_geojson', 'route_geojson'], true)) {
                $raw = $attributes[$field] ?? null;
                try {
                    $value = $raw === null ? null : $this->orderedJson(json_decode($raw, false, 512, JSON_THROW_ON_ERROR));
                    $values[$field] = json_encode($value, JSON_THROW_ON_ERROR);

                    continue;
                } catch (JsonException) {
                    // Legacy corrupt JSON, if an engine permits it, still has a deterministic review identity.
                    $values[$field] = 'invalid-json:'.hash('sha256', $raw);

                    continue;
                }
            }

            $value = $record->getAttribute($field);
            $values[$field] = json_encode($value instanceof DateTimeInterface ? $record->fromDateTime($value) : $value, JSON_THROW_ON_ERROR);
        }

        return $values;
    }

    private function orderedJson(mixed $value): mixed
    {
        if ($value instanceof stdClass) {
            $fields = (array) $value;
            ksort($fields, SORT_STRING);

            return (object) array_map($this->orderedJson(...), $fields);
        }
        if (is_array($value)) {
            return array_map($this->orderedJson(...), $value);
        }

        return is_float($value) && $value === 0.0 ? 0 : $value;
    }

    private function mutationFailed(): never
    {
        Log::warning('Administrative verification mutation failed', ['reason' => 'revision_mutation_failed']);
        abort(500, 'Perubahan belum dapat dikonfirmasi. Periksa kembali data tersimpan.');
    }
}
