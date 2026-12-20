<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Models\TripStop;
use App\Services\Trips\EditTripRoute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Takes a stop out of a trip, if nothing is loaded or unloaded there. */
class RemoveTripStopController extends Controller
{
    public function __invoke(Trip $trip, TripStop $stop, EditTripRoute $editTripRoute): RedirectResponse
    {
        Gate::authorize('update', $trip);

        $error = $editTripRoute->removeStop($trip, $stop);

        return $error ? redirect()->back()->with(['error' => $error]) : redirect()->back();
    }
}
