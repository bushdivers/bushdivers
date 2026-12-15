<?php

namespace App\Services\Rentals;

use App\Models\Airport;
use App\Models\Fleet;

class CanRentAt
{
    /**
     * Rentals are offered at hubs and large airports; aircraft marked as
     * larger rentals also need at least a medium airport.
     */
    public function execute(Fleet $fleet, Airport $airport): bool
    {
        if (!$fleet->is_rental) {
            return false;
        }
        if (!$airport->is_hub && $airport->size < 4) {
            return false;
        }
        if ((int) $fleet->rental_size === 1 && $airport->size < 3) {
            return false;
        }

        return true;
    }
}
