<?php

namespace App\Models;

use App\Models\Enums\PirepState;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Override;

class Pirep extends Model
{
    /**
     * @use HasFactory<\Database\Factories\PirepFactory>
     */
    use HasFactory;

    public $incrementing = false;
    protected $keyType = 'string';

    #[Override]
    protected function casts(): array
    {
        return [
            'is_rental' => 'boolean',
            'is_manual' => 'boolean',
            'is_empty' => 'boolean',
        ];
    }

    /**
     * @param Builder<Pirep>  $query
     */
    #[Scope]
    protected function inactive(Builder $query): void
    {
        $query->where(function ($q) {
            $q->where('state', PirepState::DISPATCH)
                ->where('updated_at', '<', now()->subHours(8));
        })->orWhere(function ($q) {
            $q->where('state', PirepState::IN_PROGRESS)
                ->where('updated_at', '<', now()->subHours(2));
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pilot(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * @return BelongsTo<Aircraft, $this>
     */
    public function aircraft(): BelongsTo
    {
        return $this->belongsTo(Aircraft::class);
    }

    /**
     * @return BelongsTo<Rental, $this>
     */
    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class, 'aircraft_id', 'id');
    }

    /**
     * @return HasMany<FlightLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(FlightLog::class);
    }

    /**
     * @return HasOne<FlightLog, $this>
     */
    public function latestLog(): HasOne
    {
        return $this->hasOne(FlightLog::class)->latestOfMany();
    }

    /**
     * @return BelongsTo<Airport, $this>
     */
    public function depAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'departure_airport_id', 'id');
    }

    /**
     * @return BelongsTo<Airport, $this>
     */
    public function arrAirport(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'arrival_airport_id', 'id');
    }

    /**
     * @return BelongsTo<Tour, $this>
     */
    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }

    /**
     * The trip this leg was dispatched from, if any.
     *
     * @return BelongsTo<Trip, $this>
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /**
     * @return BelongsTo<FleetVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(FleetVariant::class, 'fleet_variant_id');
    }


}
