<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FamilyGroup extends Model
{
    protected $fillable = ['user_id', 'name'];

    protected $hidden = ['meeting_point'];

    protected function casts(): array
    {
        return ['meeting_point' => 'array'];
    }

    public function managementAvailable(): bool
    {
        return array_key_exists('meeting_point', $this->getAttributes());
    }

    // A shelter reference must never freeze a previously valid destination.
    public function meetingPointData(): ?array
    {
        $point = $this->meeting_point;
        if (! isset($point['shelter_id'])) {
            return $point;
        }
        $shelter = Shelter::find($point['shelter_id']);

        return $shelter?->canNavigate() ? [
            'shelter_id' => $shelter->id, 'name' => $shelter->name,
            'latitude' => (float) $shelter->latitude, 'longitude' => (float) $shelter->longitude,
        ] : null;
    }

    public function managementData(): array
    {
        return ['family_management_available' => $this->managementAvailable(), 'meeting_point' => $this->meetingPointData()];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(FamilyMember::class)->orderBy('id');
    }
}
