<?php

namespace App\Models;

use App\Contracts\IsLocatable;
use App\Models\Concerns\HasLocation;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Location\Coordinate;

class Aircraft extends Model implements IsLocatable
{
    /**
     * @use HasFactory<\Database\Factories\AircraftFactory>
     */
    use HasFactory;
    use HasLocation;

    /**
     * owner_id of a Bush Divers fleet aircraft. A null owner_id means it is
     * listed for sale; any other value is the pilot who owns it.
     */
    public const FLEET_OWNER = 0;

    protected $appends = [
        'maintenance_status',
        'total_condition'
    ];

    protected $fillable = [
        'owner_id',
        'fleet_id',
        'current_airport_id',
        'wear',
        'is_ferry',
        'ferry_user_id'
    ];

    protected $casts = [
        'last_inspected_at' => 'datetime',
        'is_ferry' => 'boolean'
    ];

    /**
     * @return BelongsTo<Fleet, $this>
     */
    public function fleet(): BelongsTo
    {
        return $this->belongsTo(Fleet::class);
    }

    /**
     * @return BelongsTo<FleetVariant, $this>
     */
    public function lastVariant(): BelongsTo
    {
        return $this->belongsTo(FleetVariant::class, 'fleet_variant_id');
    }

    /**
     * Who sold it to the marketplace (null for the fleet, id 0, or never sold).
     *
     * @return BelongsTo<User, $this>
     */
    public function previousOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'previous_owner_id');
    }

    /**
     * @return BelongsTo<Airport, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'current_airport_id');
    }

    /**
     * @return BelongsTo<Airport, $this>
     */
    public function hub(): BelongsTo
    {
        return $this->belongsTo(Airport::class, 'hub_id');
    }

    /**
     * @return HasMany<Pirep, $this>
     */
    public function pireps(): HasMany
    {
        return $this->hasMany(Pirep::class, 'aircraft_id', 'id')->orderBy('submitted_at', 'desc');
    }

    /**
     * @return HasOne<Pirep, $this>
     */
    public function lastPirep(): HasOne
    {
        return $this->hasOne(Pirep::class, 'aircraft_id', 'id')->latestOfMany('submitted_at');
    }

    /**
     * @return HasMany<AircraftEngine, $this>
     */
    public function engines(): HasMany
    {
        return $this->hasMany(AircraftEngine::class);
    }

    /**
     * @return HasMany<MaintenanceLog, $this>
     */
    public function maintenance(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class)->orderBy('created_at', 'desc');
    }

    /**
     * @param Builder<Aircraft>  $query
     */
    #[Scope]
    protected function isFleet(Builder $query): void
    {
        $query->where($query->qualifyColumn('owner_id'), self::FLEET_OWNER);
    }

    /**
     * @param Builder<Aircraft>  $query
     */
    #[Scope]
    protected function isPrivate(Builder $query): void
    {
        $query->where($query->qualifyColumn('owner_id'), '!=', self::FLEET_OWNER);
    }

    /** A Bush Divers fleet aircraft (not a pilot's, and not one for sale). */
    public function ownedByFleet(): bool
    {
        return $this->owner_id !== null && (int) $this->owner_id === self::FLEET_OWNER;
    }

    /**
     * @return Attribute<int, int>
     */
    protected function wear(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value,
            set: fn ($value) => max(0, min(100, $value)),
        );
    }

    /**
     * @return Attribute<float, float>
     */
    protected function fuelOnboard(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value,
            set: fn ($value) => max(0, $value),
        );
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function maintenanceStatus(): Attribute
    {
        return Attribute::make(
            get: function () {
                $oneYearAgo = Carbon::now()->subYear();
                if ($this->last_inspected_at && $this->last_inspected_at->lessThan($oneYearAgo)) {
                    return true;
                }

                // check tbo and 100hr
                foreach ($this->engines as $engine) {
                    if ($engine->mins_since_tbo >= $this->fleet->tbo_mins) {
                        return true;
                    }
                    if ($engine->mins_since_100hr >= (100 * 60)) {
                        return true;
                    }
                }

                return false;
            }
        );
    }

    /**
     * @return Attribute<float, never>
     */
    protected function totalCondition(): Attribute
    {
        return Attribute::make(
            get: function () {
                $numEngines = $this->engines->count();
                $totalEngineWear = $this->engines->sum('wear');
                $total = $this->wear + $totalEngineWear;
                return round($total / ($numEngines + 1));
            }
        );
    }

    public function getCoordinate(): Coordinate
    {
        return new Coordinate($this->last_lat, $this->last_lon);
    }
}
