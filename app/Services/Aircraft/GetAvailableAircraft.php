<?php

namespace App\Services\Aircraft;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Enums\AircraftState;
use App\Models\Enums\AircraftStatus;
use App\Models\Rental;
use Illuminate\Support\Collection;

/**
 * Aircraft a pilot can fly from an airport: available fleet aircraft, fleet
 * aircraft they're ferrying, their own aircraft, and their active rentals.
 */
class GetAvailableAircraft
{
    /**
     * @return Collection<int, Aircraft|Rental>
     */
    public function execute(Airport $location, int $userId): Collection
    {
        $aircraft = Aircraft::with(['fleet.variants', 'engines'])
            ->where('state', AircraftState::AVAILABLE)
            ->where('status', AircraftStatus::ACTIVE)
            ->where('current_airport_id', $location->id)
            ->where(function ($baseQ) use ($userId) {
                $baseQ->where(fn ($q) => $q->where('owner_id', 0)->where('is_ferry', false)) // fleet
                    ->orWhere(fn ($q) => $q->where('owner_id', 0)->where('is_ferry', true)->where('ferry_user_id', $userId)) // ferry
                    ->orWhere(fn ($q) => $q->where('owner_id', $userId)); // private
            })->get();

        $rentalAc = Rental::with('fleet.variants')
            ->where('user_id', $userId)
            ->where('is_active', true)
            ->where('current_airport_id', $location->id)
            ->get();

        return $aircraft->concat($rentalAc);
    }
}
