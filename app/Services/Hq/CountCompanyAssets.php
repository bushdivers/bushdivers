<?php

namespace App\Services\Hq;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Enums\AircraftStatus;

/**
 * How many aircraft and hubs the company has, for the HQ tabs. Counts the
 * same aircraft as ListCompanyFleet and the same hubs as ListCompanyHubs.
 */
class CountCompanyAssets
{
    /** @return array{fleet: int, hubs: int} */
    public function execute(): array
    {
        return [
            'fleet' => Aircraft::isFleet()
                ->where('is_ferry', false)
                ->where('status', '!=', AircraftStatus::SCRAPPED)
                ->count(),
            'hubs' => Airport::hub()->count(),
        ];
    }
}
