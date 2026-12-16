<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FloodAlertEventRead extends Model
{
    protected $fillable = ['user_id', 'flood_alert_event_id', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(FloodAlertEvent::class, 'flood_alert_event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
