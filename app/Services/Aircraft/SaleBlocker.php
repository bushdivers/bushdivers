<?php

namespace App\Services\Aircraft;

use App\Models\Aircraft;
use App\Models\Enums\AircraftState;
use App\Models\Enums\TripStatus;
use App\Models\Trip;

/**
 * Why an aircraft can't be sold right now, if anything: it is booked or
 * flying, or a planned or active trip is built around it.
 */
class SaleBlocker
{
    public function reason(Aircraft $aircraft): ?string
    {
        if ((int) $aircraft->state !== AircraftState::AVAILABLE) {
            return 'This aircraft is booked or in use, so it cannot be sold';
        }

        $inTrip = Trip::query()
            ->where('aircraft_id', $aircraft->id)
            ->where('is_rental', false)
            ->whereIn('status', TripStatus::current())
            ->exists();

        return $inTrip ? 'This aircraft is part of a planned trip, so it cannot be sold' : null;
    }
}
