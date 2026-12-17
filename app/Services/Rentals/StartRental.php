<?php

namespace App\Services\Rentals;

use App\Models\Airport;
use App\Models\Enums\RentalTerms;
use App\Models\Fleet;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Services\Aircraft\FindAvailableRegistration;

class StartRental
{
    protected string $reg = '';

    public function __construct(protected FindAvailableRegistration $findAvailableRegistration)
    {
    }

    /**
     * What a pilot must have in their balance to rent a type: the minimum
     * charge, so they can always pay for the rental when they return it.
     */
    public function minimumCharge(Fleet $fleet): float
    {
        return RentalTerms::MINIMUM_HOURS * (float) $fleet->rental_cost;
    }

    /**
     * Rents a type to the pilot at an airport. False when their balance
     * doesn't cover the minimum charge.
     */
    public function execute($id, $userId, $icao): bool
    {
        if (User::findOrFail($userId)->balance < $this->minimumCharge(Fleet::findOrFail($id))) {
            return false;
        }

        // Locked, so two pilots can't both take the same idle rental.
        DB::transaction(function () use ($id, $userId, $icao) {
            $airport = Airport::where('identifier', $icao)->first();

            $existingRental = Rental::where('current_airport_id', $airport->id)->where('fleet_id', $id)->where('is_active', false)->lockForUpdate()->first();
            if ($existingRental) {
                $existingRental->user_id = $userId;
                $existingRental->is_active = true;
                $existingRental->rental_airport_id = $airport->id;
                $existingRental->started_at = now();
                $existingRental->return_by = now()->addDays(RentalTerms::PERIOD_DAYS);
                $existingRental->save();
            } else {
                $reg = $this->findAvailableRegistration->execute($airport->country_code, true);

                $rental = new Rental();
                $rental->registration = $reg;
                $rental->user_id = $userId;
                $rental->fleet_id = $id;
                $rental->current_airport_id = $airport->id;
                $rental->rental_airport_id = $airport->id;
                $rental->started_at = now();
                $rental->return_by = now()->addDays(RentalTerms::PERIOD_DAYS);
                $rental->save();
            }
        });

        return true;
    }
}
