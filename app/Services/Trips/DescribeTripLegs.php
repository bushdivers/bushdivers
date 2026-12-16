<?php

namespace App\Services\Trips;

use App\Models\Airport;
use App\Models\Contract;
use App\Models\Enums\PirepState;
use App\Models\Trip;
use App\Models\TripStop;
use Illuminate\Support\Collection;

/**
 * Works out a trip's legs from its stops and contracts.
 *
 * Each contract still to deliver boards at the first stop (from the stop
 * the pilot has reached) where its cargo is now, and leaves at the first
 * stop after that which is its destination. A contract with no such pair is
 * off the route.
 */
class DescribeTripLegs
{
    /**
     * @return array{
     *     reached: int,
     *     legs: list<array{index: int, from: int, to: int, distance: float, board: list<int>, leave: list<int>, on_board: list<int>}>,
     *     off_route: list<int>,
     * }
     */
    public function execute(Trip $trip): array
    {
        $trip->loadMissing(['stops.airport', 'contracts']);

        $stops = $trip->stops->values();
        $reached = $this->stopReached($trip);
        $placements = $this->place($stops, $trip->contracts, $reached);

        $legs = [];
        for ($i = 0; $i < $stops->count() - 1; $i++) {
            $legs[] = [
                'index' => $i,
                'from' => $stops[$i]->id,
                'to' => $stops[$i + 1]->id,
                'distance' => Airport::distanceBetween($stops[$i]->airport, $stops[$i + 1]->airport),
                'board' => $this->ids($placements, fn ($p) => $p['board'] === $i),
                'leave' => $this->ids($placements, fn ($p) => $p['leave'] === $i + 1),
                'on_board' => $this->ids($placements, fn ($p) => $p['board'] <= $i && $p['leave'] > $i),
            ];
        }

        $offRoute = $trip->contracts
            ->filter(fn (Contract $c) => !$c->is_completed && !isset($placements[$c->id]))
            ->pluck('id')->values()->all();

        return ['reached' => $reached, 'legs' => $legs, 'off_route' => $offRoute];
    }

    /**
     * The index of the stop the trip has got to: one per leg dispatched from
     * it (a cancelled dispatch is deleted; a rejected one doesn't count).
     */
    public function stopReached(Trip $trip): int
    {
        return $trip->pireps()->where('state', '!=', PirepState::REJECTED)->count();
    }

    /**
     * Where each undelivered contract boards and leaves, by stop index.
     *
     * @param Collection<int, TripStop> $stops
     * @param Collection<int, Contract> $contracts
     * @return array<int, array{board: int, leave: int}>
     */
    public function place(Collection $stops, Collection $contracts, int $from = 0): array
    {
        $placements = [];
        foreach ($contracts as $contract) {
            if ($contract->is_completed) {
                continue;
            }
            $board = $this->firstStopAt($stops, (int) $contract->current_airport_id, $from);
            $leave = $board === null ? null : $this->firstStopAt($stops, (int) $contract->arr_airport_id, $board + 1);
            if ($leave !== null) {
                $placements[$contract->id] = ['board' => $board, 'leave' => $leave];
            }
        }

        return $placements;
    }

    /** @param Collection<int, TripStop> $stops */
    public function firstStopAt(Collection $stops, int $airportId, int $from): ?int
    {
        for ($i = $from; $i < $stops->count(); $i++) {
            if ((int) $stops[$i]->airport_id === $airportId) {
                return $i;
            }
        }

        return null;
    }

    /**
     * @param array<int, array{board: int, leave: int}> $placements
     * @return list<int>
     */
    private function ids(array $placements, callable $where): array
    {
        return array_keys(array_filter($placements, $where));
    }
}
