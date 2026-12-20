<?php

namespace App\Services\Trips;

use App\Models\Trip;

/**
 * A trip as its pages show it: the planning aircraft, the stops, the
 * contracts and the legs between the stops. Weights and fuel per leg are
 * worked out on the page with the same helpers Dispatch uses.
 */
class DescribeTrip
{
    public function __construct(protected DescribeTripLegs $describeTripLegs)
    {
    }

    /** @return array<string, mixed> */
    public function execute(Trip $trip): array
    {
        $trip->load(['stops.airport', 'contracts.depAirport', 'contracts.currentAirport', 'contracts.arrAirport']);
        $legs = $this->describeTripLegs->execute($trip);

        return [
            'id' => $trip->id,
            'name' => $trip->name,
            'status' => $trip->status,
            'aircraft' => $trip->aircraft(),
            'is_rental' => $trip->is_rental,
            'fleet_variant_id' => $trip->fleet_variant_id,
            'stops' => $trip->stops->map(fn ($s) => [
                'id' => $s->id,
                'position' => $s->position,
                'airport' => $s->airport,
            ])->values(),
            'contracts' => $trip->contracts->values(),
            'legs' => $legs['legs'],
            'reached' => $legs['reached'],
            'off_route' => $legs['off_route'],
        ];
    }
}
