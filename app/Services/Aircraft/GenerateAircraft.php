<?php

namespace App\Services\Aircraft;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Fleet;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Keeps used aircraft for sale around an airport: each type has a target
 * number within 300 nm (from its popularity and size), and the shortfall
 * is generated at random airports of size 3 or more nearby. Third-party
 * airports are left out.
 */
class GenerateAircraft
{
    public const RANGE_NM = 300;

    public function __construct(protected GenerateAircraftDetails $generateAircraftDetails)
    {
    }

    /**
     * Top up one type around an airport.
     */
    public function execute($type, Airport $location): void
    {
        $this->topUp($location, Fleet::whereKey($type)->get());
    }

    /**
     * Top up several types around an airport, finding the airports in range
     * and counting what's already for sale once for all of them.
     *
     * @param  Collection<int, Fleet>  $fleets
     * @return int How many aircraft were generated
     */
    public function topUp(Airport $location, Collection $fleets): int
    {
        $airports = Airport::base()->inRangeOf($location, 0, self::RANGE_NM)->get();
        $destinations = $airports->where('size', '>=', 3);
        if ($destinations->isEmpty()) {
            return 0;
        }

        $forSale = Aircraft::whereNull('owner_id')
            ->whereIn('fleet_id', $fleets->pluck('id'))
            ->whereIn('current_airport_id', $airports->pluck('id'))
            ->selectRaw('fleet_id, count(*) as n')
            ->groupBy('fleet_id')
            ->pluck('n', 'fleet_id');

        $generated = 0;
        foreach ($fleets as $fleet) {
            $shortfall = $this->target($fleet) - (int) ($forSale[$fleet->id] ?? 0);
            try {
                for ($i = 0; $i < $shortfall; $i++) {
                    $airport = $destinations->random();
                    $this->generateAircraftDetails->execute($fleet, $airport, $airport->country_code);
                    $generated++;
                }
            } catch (\Exception $e) {
                Log::error("Unable to generate all aircraft for fleet {$fleet->id}. Error: ".$e->getMessage());
            }
        }

        return $generated;
    }

    /**
     * How many of a type should be for sale around an airport.
     */
    private function target(Fleet $fleet): int
    {
        $popularity = match ((int) $fleet->popularity) {
            1 => 5,
            2 => 10,
            3 => 15,
            default => 0,
        };
        $size = match ($fleet->size) {
            'S' => 15,
            'M' => 10,
            'L' => 5,
            default => 0,
        };

        return (int) round(($popularity + $size) / 2);
    }
}
