<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FloodAlertEvent extends Model
{
    public const RESIDENT_SOURCE = 'admin_manual_simulation';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['observed_at' => 'datetime', 'water_level_cm' => 'float'];
    }

    public function detection(): BelongsTo
    {
        return $this->belongsTo(AiDetection::class);
    }

    public function reads(): HasMany
    {
        return $this->hasMany(FloodAlertEventRead::class, 'flood_alert_event_id');
    }
}
