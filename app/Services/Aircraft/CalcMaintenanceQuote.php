<?php

namespace App\Services\Aircraft;

use App\Models\Aircraft;
use App\Models\AircraftEngine;
use App\Models\Enums\MaintenanceTypes;

class CalcMaintenanceQuote
{
    public function __construct(protected GetMaintenanceCost $getMaintenanceCost)
    {
    }

    /**
     * What a piece of maintenance costs: the base cost for the type and the
     * aircraft's size, times 1.75 below 70% condition and 2.75 below 45%
     * (the airframe's for general maintenance, the engine's for engine work).
     */
    public function execute(Aircraft $aircraft, int $type, ?AircraftEngine $engine = null): float
    {
        $aircraft->loadMissing('fleet');
        $cost = $this->getMaintenanceCost->execute($type, $aircraft->fleet->size);

        $wear = match ($type) {
            MaintenanceTypes::GeneralMaintenance => $aircraft->wear,
            MaintenanceTypes::EngineMaintenance => $engine?->wear,
            default => null,
        };

        if ($wear !== null && $wear < 45) {
            return $cost * 2.75;
        }
        if ($wear !== null && $wear < 70) {
            return $cost * 1.75;
        }

        return $cost;
    }

    /**
     * Whether maintenance can be done at the aircraft's airport: a hub or a
     * medium airport and up.
     */
    public function availableAt(Aircraft $aircraft): bool
    {
        $aircraft->loadMissing('location');

        return $aircraft->location !== null
            && ($aircraft->location->is_hub || $aircraft->location->size >= 3);
    }
}
