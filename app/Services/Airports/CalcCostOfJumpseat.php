<?php

namespace App\Services\Airports;

use App\Models\Airport;

class CalcCostOfJumpseat
{
    public function __construct()
    {
    }

    /**
     * @return array{cost: float, distance: float}
     */
    public function execute(string $fromIcao, string $toIcao): array
    {
        $start = Airport::where('identifier', $fromIcao)->firstOrFail();
        $end = Airport::where('identifier', $toIcao)->firstOrFail();

        return $this->between($start, $end);
    }

    /**
     * The fare and distance between two airports already loaded.
     *
     * @return array{cost: float, distance: float}
     */
    public function between(Airport $start, Airport $end): array
    {
        $distance = $start->distanceTo($end);

        if ($start->is_hub && $end->is_hub) {
            $cost = 0.00;
        } else {
            $cost = round($distance * 0.25, 2);
        }

        return ['cost' => $cost, 'distance' => $distance];
    }
}
