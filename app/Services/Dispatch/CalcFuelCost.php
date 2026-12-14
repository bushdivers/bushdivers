<?php

namespace App\Services\Dispatch;

use App\Models\Airport;
use App\Models\Enums\FuelType;

/**
 * What it costs to take on (or, when negative, refund for draining) fuel at
 * an airport, at that airport's price. An airport with no price charges
 * nothing.
 */
class CalcFuelCost
{
    public function execute(Airport $airport, int $fuelType, float $gallons): float
    {
        $price = $fuelType == FuelType::AVGAS ? $airport->avgas_price : $airport->jetfuel_price;

        return round($gallons * (float) ($price ?? 0), 2);
    }
}
