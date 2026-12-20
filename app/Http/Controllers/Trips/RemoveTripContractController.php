<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Takes a contract out of the trip. It stays taken, in My contracts. */
class RemoveTripContractController extends Controller
{
    public function __invoke(Trip $trip, Contract $contract): RedirectResponse
    {
        Gate::authorize('update', $trip);

        if ($contract->active_pirep) {
            return redirect()->back()->with(['error' => 'That contract is on board a dispatched flight']);
        }

        $trip->contracts()->detach($contract);
        $trip->markEdited();

        return redirect()->back()->with(['success' => 'Removed from the trip; still in My contracts']);
    }
}
