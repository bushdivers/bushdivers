<?php

namespace App\Listeners;

use App\Events\PirepFiled;
use App\Models\Enums\TripStatus;
use App\Services\Trips\DescribeTripLegs;

/** Marks a trip completed once the flight filed is its last leg. */
class CompleteTrip
{
    public function __construct(protected DescribeTripLegs $describeTripLegs)
    {
    }

    public function handle(PirepFiled $event): void
    {
        $trip = $event->pirep->trip;
        if (!$trip || $trip->status === TripStatus::COMPLETED) {
            return;
        }

        if ($this->describeTripLegs->stopReached($trip) >= $trip->stops()->count() - 1) {
            $trip->update(['status' => TripStatus::COMPLETED]);
        }
    }
}
