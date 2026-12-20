<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Trip;
use App\Services\Trips\EditTripRoute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/** Takes a contract and adds it to the trip, with any stops it needs. */
class AddTripContractController extends Controller
{
    public function __invoke(Trip $trip, Contract $contract, EditTripRoute $editTripRoute): RedirectResponse
    {
        Gate::authorize('update', $trip);

        $error = $editTripRoute->addContract($trip, $contract, Auth::user());

        return $error
            ? redirect()->back()->with(['error' => $error])
            : redirect()->back()->with(['success' => 'Added to the trip and to My contracts']);
    }
}
