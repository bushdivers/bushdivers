<?php

namespace App\Services\Trips;

use App\Models\Airport;
use App\Models\Contract;

/**
 * Where a contract would go on a route, without changing anything.
 *
 * It boards at the first stop (from the stop reached) where its cargo is
 * now, and leaves at the first stop after that which is its destination.
 * A missing airport is inserted where it adds least distance; never before
 * the stop the trip has reached.
 */
class PlaceContract
{
    /**
     * @param list<Airport> $route The trip's stops, in order
     * @return array{
     *     inserts: list<array{position: int, airport: Airport}>,
     *     detour: float,
     *     legs: list<int>,
     *     extends: bool,
     * } Inserts apply in order. Legs are the current legs it rides (by index);
     *   extends is true when it also rides beyond the current last stop.
     */
    public function execute(array $route, Contract $contract, int $reached): array
    {
        // Where each stop in the new route was in the old one (null: inserted)
        $origin = array_keys($route);
        $inserts = [];
        $detour = 0.0;

        $board = $this->find($route, (int) $contract->current_airport_id, $reached);
        if ($board === null) {
            [$board, $cost] = $this->cheapest($route, $contract->currentAirport, $reached + 1);
            $this->insert($route, $origin, $inserts, $board, $contract->currentAirport);
            $detour += $cost;
        }

        $leave = $this->find($route, (int) $contract->arr_airport_id, $board + 1);
        if ($leave === null) {
            [$leave, $cost] = $this->cheapest($route, $contract->arrAirport, $board + 1);
            $this->insert($route, $origin, $inserts, $leave, $contract->arrAirport);
            $detour += $cost;
        }

        // Each new leg lies within the old leg starting at the last original stop before it
        $legs = [];
        $extends = false;
        $lastOld = count(array_filter($origin, fn ($o) => $o !== null)) - 1;
        for ($k = $board; $k < $leave; $k++) {
            $old = $this->originBefore($origin, $k);
            if ($old >= $lastOld) {
                $extends = true;
            } else {
                $legs[$old] = $old;
            }
        }

        return ['inserts' => $inserts, 'detour' => round($detour, 1), 'legs' => array_values($legs), 'extends' => $extends];
    }

    /** @param list<Airport> $route */
    private function find(array $route, int $airportId, int $from): ?int
    {
        for ($i = $from; $i < count($route); $i++) {
            if ((int) $route[$i]->id === $airportId) {
                return $i;
            }
        }

        return null;
    }

    /**
     * The position (from $min) where inserting the airport adds least distance.
     *
     * @param list<Airport> $route
     * @return array{int, float}
     */
    private function cheapest(array $route, Airport $airport, int $min): array
    {
        $best = count($route);
        $bestCost = INF;
        for ($p = max(1, $min); $p <= count($route); $p++) {
            $prev = $route[$p - 1];
            $cost = Airport::distanceBetween($prev, $airport);
            if ($p < count($route)) {
                $next = $route[$p];
                $cost += Airport::distanceBetween($airport, $next) - Airport::distanceBetween($prev, $next);
            }
            if ($cost < $bestCost) {
                $best = $p;
                $bestCost = $cost;
            }
        }

        return [$best, max(0.0, $bestCost)];
    }

    /**
     * @param list<Airport> $route
     * @param list<int|null> $origin
     * @param list<array{position: int, airport: Airport}> $inserts
     */
    private function insert(array &$route, array &$origin, array &$inserts, int $position, Airport $airport): void
    {
        array_splice($route, $position, 0, [$airport]);
        array_splice($origin, $position, 0, [null]);
        $inserts[] = ['position' => $position, 'airport' => $airport];
    }

    /** @param list<int|null> $origin */
    private function originBefore(array $origin, int $k): int
    {
        for ($i = $k; $i >= 0; $i--) {
            if ($origin[$i] !== null) {
                return $origin[$i];
            }
        }

        return 0;
    }
}
