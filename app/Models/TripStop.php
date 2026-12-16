<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One airport on a trip, in order (position 0 is where the trip starts). */
class TripStop extends Model
{
    /**
     * @use HasFactory<\Database\Factories\TripStopFactory>
     */
    use HasFactory;

    protected $fillable = ['trip_id', 'position', 'airport_id'];

    /**
     * @return BelongsTo<Trip, $this>
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /**
     * @return BelongsTo<Airport, $this>
     */
    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class);
    }
}
