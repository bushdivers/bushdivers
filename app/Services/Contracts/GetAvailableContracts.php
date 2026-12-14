<?php

namespace App\Services\Contracts;

use App\Models\Airport;
use App\Models\Contract;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class GetAvailableContracts
{
    /**
     * Unexpired, untaken contracts leaving an airport, nearest first.
     *
     * Destinations are filtered to the pilot's preferences. The departure
     * isn't: either the pilot is already there, or they're looking for it.
     *
     * @return Collection<int, Contract>
     */
    public function execute(Airport $airport, User $user): Collection
    {
        return Contract::with(['depAirport', 'currentAirport', 'arrAirport'])
            ->whereHas('arrAirport', function (Builder $q) use ($user) {
                /** @var Builder<Airport> $q */
                return $q->forUser($user);
            })
            ->where('dep_airport_id', $airport->id)
            ->where('is_available', true)
            ->whereRaw('expires_at >= Now()')
            ->orderBy('distance')
            ->get();
    }
}
