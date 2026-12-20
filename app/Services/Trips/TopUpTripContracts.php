<?php

namespace App\Services\Trips;

use App\Models\Airport;
use App\Models\Trip;
use App\Models\User;
use App\Services\Contracts\GetAvailableContracts;
use App\Services\Contracts\TopUpContracts;

/**
 * Contracts are only made when asked for. The trip search asks for them at
 * the airports it searches from, as Find contracts does for one airport:
 * the stops still ahead, or the airport searched for.
 */
class TopUpTripContracts
{
    public function __construct(
        protected DescribeTripLegs $describeTripLegs,
        protected GetAvailableContracts $getAvailableContracts,
        protected TopUpContracts $topUpContracts,
    ) {
    }

    /**
     * The airports the search uses that are low on contracts, with how many
     * each has now.
     *
     * @return list<array{airport: Airport, count: int}>
     */
    public function needed(Trip $trip, User $user, string $scope, ?string $icao): array
    {
        $needed = [];
        foreach ($this->airports($trip, $scope, $icao) as $airport) {
            $count = $this->getAvailableContracts->execute($airport, $user)->count();
            if ($this->topUpContracts->isNeeded($airport, $count)) {
                $needed[] = ['airport' => $airport, 'count' => $count];
            }
        }

        return $needed;
    }

    public function execute(Trip $trip, User $user, string $scope, ?string $icao): void
    {
        foreach ($this->needed($trip, $user, $scope, $icao) as $low) {
            $this->topUpContracts->execute($low['airport'], $low['count']);
        }
    }

    /** @return list<Airport> */
    private function airports(Trip $trip, string $scope, ?string $icao): array
    {
        if ($scope === 'anywhere') {
            $airport = $icao ? Airport::where('identifier', strtoupper($icao))->first() : null;

            return $airport ? [$airport] : [];
        }

        $route = $trip->stops()->with('airport')->get()->pluck('airport');
        $ahead = $route->slice($this->describeTripLegs->stopReached($trip));

        return $ahead->unique('id')->values()->all();
    }
}
