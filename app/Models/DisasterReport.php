<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DisasterReport extends Model
{
    protected $fillable = ['user_id', 'title', 'latitude', 'longitude', 'occurred_at', 'event_type', 'injured', 'deceased', 'damage_level', 'description', 'evidence_paths', 'status'];

    protected function casts(): array
    {
        return ['latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'injured' => 'integer', 'deceased' => 'integer', 'evidence_paths' => 'array'];
    }

    protected function occurredAt(): Attribute
    {
        return Attribute::make(
            get: static fn ($value) => $value === null ? null : CarbonImmutable::parse($value, 'UTC')->utc(),
            set: static fn ($value) => $value === null ? null : CarbonImmutable::parse($value, 'UTC')->utc()->format('Y-m-d H:i:s'),
        )->withoutObjectCaching();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function aiAnalysis(): HasOne
    {
        return $this->hasOne(ReportAiAnalysis::class);
    }
}
