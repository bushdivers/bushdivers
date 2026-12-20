<?php

namespace App\Services\Trips;

use App\Models\Enums\TripStatus;
use App\Models\Trip;
use App\Models\User;

/**
 * The trip's next leg, for Dispatch to fill in: its destination, the
 * planning aircraft and the trip's contracts on board for it. Null when the
 * trip is done or the pilot isn't at the leg's departure.
 */
class DescribeNextLeg
{
    public function __construct(protected DescribeTripLegs $describeTripLegs)
    {
    }

    /**
     * @return array{trip_id: int, name: string, leg: int, legs: int, destination: string,
     *     aircraft_id: int|null, is_rental: bool, fleet_variant_id: int|null, contracts: list<int>}|null
     */
    public function execute(Trip $trip, User $user): ?array
    {
        if ((int) $trip->user_id !== $user->id || !in_array($trip->status, TripStatus::current(), true)) {
            return null;
        }

        $legs = $this->describeTripLegs->execute($trip);
        $next = $legs['legs'][$legs['reached']] ?? null;
        $from = $trip->stops[$legs['reached']] ?? null;
        if (!$next || !$from || (int) $from->airport_id !== (int) $user->current_airport_id) {
            return null;
        }

        return [
            'trip_id' => $trip->id,
            'name' => $trip->name,
            'leg' => $next['index'],
            'legs' => count($legs['legs']),
            'destination' => $trip->stops[$next['index'] + 1]->airport->identifier,
            'aircraft_id' => $trip->aircraft_id ? (int) $trip->aircraft_id : null,
            'is_rental' => $trip->is_rental,
            'fleet_variant_id' => $trip->fleet_variant_id ? (int) $trip->fleet_variant_id : null,
            'contracts' => $next['on_board'],
        ];
    }
}
