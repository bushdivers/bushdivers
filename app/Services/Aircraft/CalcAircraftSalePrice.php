<?php

namespace App\Services\Aircraft;

use App\Models\Aircraft;

class CalcAircraftSalePrice
{
    /**
     * What the marketplace pays for an aircraft: the type's high used price,
     * or its low one once the engines are past TBO. An aircraft that was bought
     * used never sells for more than was paid for it.
     */
    public function execute(Aircraft $aircraft): float
    {
        $aircraft->loadMissing('fleet');
        $fleet = $aircraft->fleet;

        $price = $aircraft->flight_time_mins > $fleet->tbo_mins
            ? (float) $fleet->used_low_price
            : (float) $fleet->used_high_price;

        if ($aircraft->sale_price !== null && $price > $aircraft->sale_price) {
            $lower = $aircraft->sale_price - 2000;
            $price = $lower < 0 ? (float) $aircraft->sale_price : (float) $lower;
        }

        return $price;
    }
}
