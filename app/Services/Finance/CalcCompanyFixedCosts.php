<?php

namespace App\Services\Finance;

use App\Models\Aircraft;
use App\Models\AirlineFees;
use App\Models\Airport;
use App\Models\Enums\AircraftStatus;

/**
 * What the company pays every month whether it flies or not: hub rent, and
 * parking and ownership fees for each active fleet aircraft by size. Uses the
 * same fees as the monthly charge (CalcHubFees, CalcAircraftFees).
 */
class CalcCompanyFixedCosts
{
    /**
     * @return array{hubs: float, parking: float, ownership: float, total: float}
     */
    public function execute(): array
    {
        $bySize = Aircraft::query()
            ->join('fleets', 'fleets.id', '=', 'aircraft.fleet_id')
            ->where('aircraft.owner_id', 0)
            ->where('aircraft.status', AircraftStatus::ACTIVE)
            ->selectRaw('fleets.size, COUNT(*) as aircraft')
            ->groupBy('fleets.size')
            ->pluck('aircraft', 'size');

        $fees = AirlineFees::pluck('fee_amount', 'fee_name');
        $fee = fn (string $name) => (float) ($fees[$name] ?? 0);
        $sizes = ['S' => 'Small', 'M' => 'Medium', 'L' => 'Large'];

        $parking = 0.0;
        $ownership = 0.0;
        foreach ($sizes as $size => $name) {
            $count = (int) ($bySize[$size] ?? 0);
            $parking += $count * $fee("Aircraft Parking - $name");
            $ownership += $count * $fee("Aircraft Ownership - $name");
        }

        $hubs = Airport::where('is_hub', true)->count() * $fee('Hub Rental');

        return [
            'hubs' => round($hubs, 2),
            'parking' => round($parking, 2),
            'ownership' => round($ownership, 2),
            'total' => round($hubs + $parking + $ownership, 2),
        ];
    }
}
