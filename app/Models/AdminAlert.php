<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class AdminAlert extends Model
{
    protected $fillable = [
        'title', 'hazard_type', 'risk_level', 'affected_area', 'description', 'area_geojson',
        'source_name', 'source_url', 'is_simulation', 'status', 'starts_at', 'expires_at',
        'verified_by', 'verified_at', 'author_user_id',
    ];

    protected function casts(): array
    {
        return [
            'area_geojson' => 'array', 'is_simulation' => 'boolean',
            'starts_at' => 'datetime', 'expires_at' => 'datetime', 'verified_at' => 'datetime',
        ];
    }

    public function scopePubliclyActive(Builder $query, ?DateTimeInterface $at = null): Builder
    {
        $time = self::evaluationTime($at);

        return $query->where('status', 'active')
            ->where('is_simulation', false)
            ->whereNotNull('verified_at')
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $time))
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', $time));
    }

    public function effectiveStatus(DateTimeInterface $at): string
    {
        $time = self::evaluationTime($at);
        $starts = $this->starts_at;
        $expires = $this->expires_at;

        return match (true) {
            $this->status === 'draft' => 'draft',
            $this->status === 'closed' => 'closed',
            $this->status !== 'active' => 'unknown_lifecycle',
            $this->is_simulation === true => 'simulation',
            $this->is_simulation !== false => 'unknown_provenance',
            $this->verified_at === null => 'unverified',
            $starts !== null && $expires !== null && $expires->lt($starts) => 'invalid_period',
            $starts !== null && $starts->gt($time) => 'scheduled',
            $expires !== null && $expires->lt($time) => 'expired',
            default => 'effective',
        };
    }

    private static function evaluationTime(?DateTimeInterface $at): Carbon
    {
        // Match the second precision used when Laravel binds database timestamps.
        return Carbon::instance($at ?? now())->setTimezone(config('app.timezone'))->startOfSecond();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
