<?php

namespace App\Services\Trips;

use App\Models\Airport;
use App\Models\Contract;
use App\Models\Trip;
use App\Models\TripStop;
use App\Models\User;
use App\Services\Contracts\TakeContract;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Changes to a trip's stops and contracts. Stops up to the one the trip
 * has reached are flown (or being flown) and can't change.
 *
 * Each method returns an error message, or null when it worked.
 */
class EditTripRoute
{
    public function __construct(
        protected DescribeTripLegs $describeTripLegs,
        protected TakeContract $takeContract,
        protected PlaceContract $placeContract,
    ) {
    }

    /** Adds a stop before the stop at $position, or at the end when it's past the last. */
    public function addStop(Trip $trip, Airport $airport, int $position): ?string
    {
        $stops = $trip->stops()->get();
        $position = min($position, $stops->count());

        if ($position <= $this->describeTripLegs->stopReached($trip)) {
            return 'That part of the trip has already been flown';
        }
        if ($this->sameAsNeighbour($stops, $airport, $position)) {
            return 'The trip already stops at '.$airport->identifier.' there';
        }

        $this->insertAt($trip, $airport, $position);
        $trip->markEdited();

        return null;
    }

    public function removeStop(Trip $trip, TripStop $stop): ?string
    {
        $legs = $this->describeTripLegs;
        $stops = $trip->stops()->get();
        $index = $stops->search(fn (TripStop $s) => $s->id === $stop->id);
        $reached = $legs->stopReached($trip);

        if ($index === false || $index <= $reached) {
            return 'That stop has already been flown';
        }

        $placements = $legs->place($stops, $trip->contracts()->get(), $reached);
        foreach ($placements as $p) {
            if ($p['board'] === $index || $p['leave'] === $index) {
                return 'Contracts are loaded or unloaded at '.$stop->airport->identifier;
            }
        }

        DB::transaction(function () use ($trip, $stop) {
            $stop->delete();
            $this->renumber($trip);
        });
        $trip->markEdited();

        return null;
    }

    /**
     * Takes the contract for the pilot (if it isn't theirs already) and adds
     * it to the trip, adding its airports as stops where the route doesn't
     * already pass them in order (see PlaceContract).
     */
    public function addContract(Trip $trip, Contract $contract, User $user): ?string
    {
        $inTrip = DB::table('contract_trip')->where('contract_id', $contract->id)->value('trip_id');
        if ($inTrip !== null) {
            return (int) $inTrip === $trip->id ? null : 'That contract is already in another trip';
        }
        if ($contract->is_completed) {
            return 'That contract is no longer available';
        }
        if ($contract->expires_at < now()) {
            return 'That contract has expired';
        }
        if ((int) $contract->user_id !== $user->id && !$contract->is_available) {
            return 'Another pilot has just taken this contract';
        }
        if (!$this->takeContract->execute($contract, $user)) {
            return 'Another pilot has just taken this contract';
        }

        DB::transaction(function () use ($trip, $contract) {
            $route = $trip->stops()->with('airport')->get()->pluck('airport')->all();
            $place = $this->placeContract->execute($route, $contract, $this->describeTripLegs->stopReached($trip));
            foreach ($place['inserts'] as $insert) {
                $this->insertAt($trip, $insert['airport'], $insert['position']);
            }
            $trip->contracts()->attach($contract);
        });
        $trip->markEdited();

        return null;
    }

    private function insertAt(Trip $trip, Airport $airport, int $position): void
    {
        DB::transaction(function () use ($trip, $airport, $position) {
            $trip->stops()->where('position', '>=', $position)->increment('position');
            $trip->stops()->create(['position' => $position, 'airport_id' => $airport->id]);
        });
    }

    private function renumber(Trip $trip): void
    {
        foreach ($trip->stops()->get()->values() as $i => $stop) {
            if ($stop->position !== $i) {
                $stop->update(['position' => $i]);
            }
        }
    }

    /** @param Collection<int, TripStop> $stops */
    private function sameAsNeighbour(Collection $stops, Airport $airport, int $position): bool
    {
        $before = $stops[$position - 1] ?? null;
        $after = $stops[$position] ?? null;

        return (int) $before?->airport_id === $airport->id || (int) $after?->airport_id === $airport->id;
    }
}
