<?php

namespace App\Models;

use App\Models\Enums\TripStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

/**
 * @property TripStatus $status
 *
 * A pilot's plan for one aircraft: ordered stops and the taken contracts
 * flown between them. Legs aren't stored; each pair of stops is one.
 */
class Trip extends Model
{
    /**
     * @use HasFactory<\Database\Factories\TripFactory>
     */
    use HasFactory;

    protected $fillable = ['user_id', 'name', 'aircraft_id', 'is_rental', 'fleet_variant_id', 'status'];

    #[Override]
    protected function casts(): array
    {
        return [
            'is_rental' => 'boolean',
            'status' => TripStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<FleetVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(FleetVariant::class, 'fleet_variant_id');
    }

    /**
     * @return HasMany<TripStop, $this>
     */
    public function stops(): HasMany
    {
        return $this->hasMany(TripStop::class)->orderBy('position');
    }

    /**
     * @return BelongsToMany<Contract, $this>
     */
    public function contracts(): BelongsToMany
    {
        return $this->belongsToMany(Contract::class)->withTimestamps();
    }

    /**
     * @return HasMany<Pirep, $this>
     */
    public function pireps(): HasMany
    {
        return $this->hasMany(Pirep::class);
    }

    /** The planning aircraft: a fleet or owned aircraft, or a rental. */
    public function aircraft(): Aircraft|Rental|null
    {
        if (!$this->aircraft_id) {
            return null;
        }

        return $this->is_rental
            ? Rental::with('fleet.variants')->find($this->aircraft_id)
            : Aircraft::with('fleet.variants')->find($this->aircraft_id);
    }

    /** A planned trip that's changed goes back to draft, to be finalised again. */
    public function markEdited(): void
    {
        if ($this->status === TripStatus::PLANNED) {
            $this->update(['status' => TripStatus::DRAFT]);
        }
    }
}
