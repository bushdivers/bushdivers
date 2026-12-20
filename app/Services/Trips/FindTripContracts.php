<?php

namespace App\Services\Trips;

use App\Models\Airport;
use App\Models\Contract;
use App\Models\Trip;
use App\Models\User;
use App\Services\Contracts\GetAvailableContracts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Contracts a pilot could add to a trip: available ones, and their own
 * taken ones that aren't in a trip yet. Each comes with where it would ride
 * on the trip and the distance it adds.
 *
 * - leg: boards at or before the leg and leaves after it, on the route as it is
 * - trip: boards and leaves within the radius of the route still to fly,
 *   going forwards (it adds no more than a stop's worth of detour each);
 *   with only the start planned, boards near it and goes anywhere
 * - anywhere: leaves from or goes to one airport
 */
class FindTripContracts
{
    public const LIMIT = 50;

    public const RADII = [10, 25, 50];

    public function __construct(
        protected GetAvailableContracts $getAvailableContracts,
        protected DescribeTripLegs $describeTripLegs,
        protected PlaceContract $placeContract,
    ) {
    }

    /**
     * @return list<array{contract: Contract, legs: list<int>, extends: bool, detour: float, new_stops: list<string>}>
     */
    public function execute(Trip $trip, User $user, string $scope, int $leg = 0, int $radius = 25, ?string $icao = null): array
    {
        $route = $trip->stops()->with('airport')->get()->pluck('airport')->all();
        $reached = $this->describeTripLegs->stopReached($trip);
        $ahead = array_slice($route, $reached);
        if (!$ahead) {
            return [];
        }

        $contracts = match ($scope) {
            'leg' => $this->onLeg($user, $route, $reached, $leg),
            'trip' => $this->nearRoute($user, $ahead, $radius),
            'anywhere' => $this->atAirport($user, $icao),
            default => new Collection(),
        };

        $results = [];
        foreach ($contracts as $contract) {
            $place = $this->placeContract->execute($route, $contract, $reached);
            if ($scope === 'leg' && ($place['inserts'] || !in_array($leg, $place['legs'], true))) {
                continue;
            }
            if ($scope === 'trip' && count($ahead) > 1 && $place['detour'] > 2 * $radius * count($place['inserts']) + 1) {
                continue;
            }
            $results[] = [
                'contract' => $contract,
                'legs' => $place['legs'],
                'extends' => $place['extends'],
                'detour' => $place['detour'],
                'new_stops' => array_map(fn ($i) => $i['airport']->identifier, $place['inserts']),
            ];
        }

        usort($results, fn ($a, $b) => [$a['detour'], -$a['contract']->contract_value] <=> [$b['detour'], -$b['contract']->contract_value]);

        return array_slice($results, 0, self::LIMIT);
    }

    /**
     * Boards at a stop up to the leg and goes to a stop after it.
     *
     * @param list<Airport> $route
     * @return Collection<int, Contract>
     */
    private function onLeg(User $user, array $route, int $reached, int $leg): Collection
    {
        $from = array_map(fn (Airport $a) => $a->id, array_slice($route, $reached, max(0, $leg - $reached + 1)));
        $to = array_map(fn (Airport $a) => $a->id, array_slice($route, $leg + 1));

        return $this->candidates($user, fn (Builder $q) => $q->whereIn('current_airport_id', $from)->whereIn('arr_airport_id', $to));
    }

    /**
     * Boards and leaves within the radius of the route ahead.
     *
     * @param list<Airport> $ahead
     * @return Collection<int, Contract>
     */
    private function nearRoute(User $user, array $ahead, int $radius): Collection
    {
        $near = $this->airportsNear($ahead, $radius);

        // With only the start planned, anything leaving near it sets the route
        if (count($ahead) === 1) {
            return $this->candidates($user, fn (Builder $q) => $q->whereIn('current_airport_id', $near));
        }

        return $this->candidates($user, fn (Builder $q) => $q->whereIn('current_airport_id', $near)->whereIn('arr_airport_id', $near));
    }

    /** @return Collection<int, Contract> */
    private function atAirport(User $user, ?string $icao): Collection
    {
        $airport = $icao ? Airport::where('identifier', strtoupper($icao))->first() : null;
        if (!$airport) {
            return new Collection();
        }

        return $this->candidates($user, fn (Builder $q) => $q->where(
            fn ($q) => $q->where('current_airport_id', $airport->id)->orWhere('arr_airport_id', $airport->id)
        ));
    }

    /**
     * Airports within the radius of any leg of the route (or its only stop).
     *
     * @param list<Airport> $ahead
     * @return list<int>
     */
    private function airportsNear(array $ahead, int $radius): array
    {
        $margin = $radius / 60; // degrees of latitude
        $lats = array_map(fn (Airport $a) => (float) $a->lat, $ahead);
        $lons = array_map(fn (Airport $a) => (float) $a->lon, $ahead);
        $lonMargin = $margin / max(0.1, cos(deg2rad(max(array_map('abs', $lats)))));

        $box = Airport::query()
            ->whereBetween('lat', [min($lats) - $margin, max($lats) + $margin])
            ->whereBetween('lon', [min($lons) - $lonMargin, max($lons) + $lonMargin])
            ->get(['id', 'lat', 'lon']);

        return $box->filter(function (Airport $a) use ($ahead, $radius) {
            if (count($ahead) === 1) {
                return Airport::distanceBetween($a, $ahead[0]) <= $radius;
            }
            for ($i = 0; $i < count($ahead) - 1; $i++) {
                if ($this->distanceToLeg($a, $ahead[$i], $ahead[$i + 1]) <= $radius) {
                    return true;
                }
            }

            return false;
        })->pluck('id')->all();
    }

    /**
     * Nautical miles from a point to the great-circle leg between two airports
     * (to the nearer end, past either end).
     */
    private function distanceToLeg(Airport $point, Airport $from, Airport $to): float
    {
        $r = 3440.065; // earth radius, NM
        $d13 = Airport::distanceBetween($from, $point) / $r;
        $d12 = Airport::distanceBetween($from, $to) / $r;
        if ($d12 == 0.0) {
            return $d13 * $r;
        }
        $angle = deg2rad($from->bearingTo($point) - $from->bearingTo($to));
        $crossTrack = asin(sin($d13) * sin($angle));
        $alongTrack = cos($angle) < 0 ? -1 : acos(min(1, cos($d13) / cos($crossTrack)));

        if ($alongTrack < 0) {
            return $d13 * $r;
        }
        if ($alongTrack > $d12) {
            return Airport::distanceBetween($to, $point);
        }

        return abs($crossTrack) * $r;
    }

    /**
     * Available contracts, and the pilot's own that aren't flying or in a trip.
     *
     * @param callable(Builder<Contract>): mixed $where
     * @return Collection<int, Contract>
     */
    private function candidates(User $user, callable $where): Collection
    {
        $with = ['depAirport', 'currentAirport', 'arrAirport'];
        $available = $this->getAvailableContracts->query($user)->with($with)->tap($where)->limit(500)->get();
        $mine = Contract::with($with)
            ->where('user_id', $user->id)
            ->where('is_completed', false)
            ->where('expires_at', '>=', now())
            ->whereNull('active_pirep')
            ->whereNotIn('id', fn ($q) => $q->select('contract_id')->from('contract_trip'))
            ->tap($where)
            ->get();

        return $mine->concat($available);
    }
}
