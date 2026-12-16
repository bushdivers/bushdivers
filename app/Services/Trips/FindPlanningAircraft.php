<?php

namespace App\Services\Trips;

use App\Models\Airport;
use App\Models\Rental;
use App\Services\Aircraft\GetAvailableAircraft;

/**
 * Finds an aircraft the pilot could dispatch from an airport now, to plan a
 * trip with. It isn't booked: Dispatch does that when a leg is filed.
 */
class FindPlanningAircraft
{
    public function __construct(protected GetAvailableAircraft $getAvailableAircraft)
    {
    }

    /** @return array{aircraft_id: int, is_rental: bool, fleet_variant_id: int}|null */
    public function execute(Airport $airport, int $userId, string $registration, int $variantId): ?array
    {
        $aircraft = $this->getAvailableAircraft->execute($airport, $userId)
            ->first(fn ($ac) => $ac->registration === $registration);
        if (!$aircraft || !$aircraft->fleet->variants->contains('id', $variantId)) {
            return null;
        }

        return [
            'aircraft_id' => $aircraft->id,
            'is_rental' => $aircraft instanceof Rental,
            'fleet_variant_id' => $variantId,
        ];
    }
}
