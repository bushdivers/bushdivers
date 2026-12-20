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
        return $this->query($user)
            ->with(['depAirport', 'currentAirport', 'arrAirport'])
            ->where('dep_airport_id', $airport->id)
            ->orderBy('distance')
            ->get();
    }

    /**
     * Unexpired, untaken contracts to destinations the pilot can fly to,
     * from any airport.
     *
     * @return Builder<Contract>
     */
    public function query(User $user): Builder
    {
        return Contract::query()
            ->whereHas('arrAirport', function (Builder $q) use ($user) {
                /** @var Builder<Airport> $q */
                return $q->forUser($user);
            })
            ->where('is_available', true)
            ->where('expires_at', '>=', now());
    }
}
