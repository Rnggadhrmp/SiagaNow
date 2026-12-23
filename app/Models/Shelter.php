<?php

namespace App\Models;

use App\Services\ShelterDistanceRanking;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class Shelter extends Model
{
    public const FACILITIES = [
        'Air bersih', 'Toilet', 'Ruang keluarga', 'Akses kursi roda',
        'Layanan kesehatan', 'Listrik', 'Dapur umum', 'Ruang menyusui', 'Tempat ibadah',
    ];

    protected $fillable = [
        'name',
        'address',
        'latitude',
        'longitude',
        'capacity',
        'occupied',
        'facilities',
        'status',
        'source',
        'source_url',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'capacity' => 'integer',
            'occupied' => 'integer',
            'facilities' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    public static function managementAvailable(): bool
    {
        return Schema::hasColumns('shelters', ['occupied', 'facilities']);
    }

    public function validateCapacity(): void
    {
        if ($this->occupied !== null && ($this->capacity === null || $this->occupied < 0 || $this->occupied > $this->capacity)) {
            throw ValidationException::withMessages(['occupied' => 'Isi kapasitas dan jumlah penghuni antara nol dan kapasitas total.']);
        }
    }

    public function getRemainingAttribute(): ?int
    {
        return $this->capacity !== null && $this->occupied !== null
            && $this->occupied >= 0 && $this->occupied <= $this->capacity
            ? $this->capacity - $this->occupied : null;
    }

    public function isSimulation(): bool
    {
        return $this->status === 'simulation' || (bool) preg_match(
            '/\b(simulasi|simulation|synthetic|sintetis|sintetik|latihan|demo|contoh|dummy|fiktif|fixture|uji coba)\b/iu',
            $this->source.' '.$this->name.' '.$this->address
        );
    }

    public function canNavigate(): bool
    {
        return ! $this->isSimulation() && $this->verified_at && filled($this->source)
            && $this->status === 'open' && $this->capacity !== 0
            && ($this->occupied === null || $this->remaining > 0)
            && ShelterDistanceRanking::validCoordinate($this->latitude, 90)
            && ShelterDistanceRanking::validCoordinate($this->longitude, 180);
    }

    public function forMap(): self
    {
        // Project only public fields, including when the optional columns are not deployed.
        $this->setVisible([
            'id', 'name', 'address', 'latitude', 'longitude', 'capacity', 'status', 'source',
            'source_url', 'verified_at', 'updated_at', 'occupied', 'remaining', 'facilities',
            'distance_km', 'is_simulation', 'simulation', 'can_navigate', 'image_url',
        ]);
        $this->is_simulation = $this->isSimulation();
        if ($this->is_simulation) {
            $this->simulation = true;
            $this->verified_at = null;
        }
        $this->can_navigate = $this->canNavigate();
        $this->occupied ??= null;
        $this->facilities ??= null;

        return $this->append('remaining');
    }
}
