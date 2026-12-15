<?php

namespace App\Services\Aircraft;

use App\Models\Aircraft;

class CalcOwnedAircraftValue
{
    public function __construct(protected CalcAircraftSalePrice $calcAircraftSalePrice)
    {
    }

    /**
     * What the pilot's aircraft would sell for on the marketplace, together.
     */
    public function execute(int $userId): float
    {
        return round(Aircraft::with('fleet')
            ->where('owner_id', $userId)
            ->get()
            ->sum(fn (Aircraft $aircraft) => $this->calcAircraftSalePrice->execute($aircraft)), 2);
    }
}
