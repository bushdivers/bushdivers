<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Http\Requests\TripRequest;
use App\Models\Airport;
use App\Models\Enums\TripStatus;
use App\Models\Trip;
use App\Services\Trips\FindPlanningAircraft;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/** Renames a trip, or (before it's flown) changes the aircraft it's planned with. */
class UpdateTripController extends Controller
{
    public function __invoke(TripRequest $request, Trip $trip, FindPlanningAircraft $findPlanningAircraft): RedirectResponse
    {
        Gate::authorize('update', $trip);

        if ($request->filled('name')) {
            $trip->name = $request->string('name')->trim()->value();
        }

        if ($request->filled('aircraft')) {
            if ($trip->status !== TripStatus::DRAFT) {
                return redirect()->back()->with(['error' => 'The aircraft can only change before the first leg is dispatched']);
            }
            $start = Airport::findOrFail($trip->stops()->value('airport_id'));
            $aircraft = $findPlanningAircraft->execute($start, Auth::id(), $request->string('aircraft'), $request->integer('fleet_variant_id'));
            if (!$aircraft) {
                return redirect()->back()->with(['error' => 'That aircraft is not available at '.$start->identifier]);
            }
            $trip->fill($aircraft);
            $trip->save();

            // From the Aircraft step: on to the load, as for a new trip.
            return redirect()->route('trips.load', $trip);
        }

        $trip->save();

        return redirect()->back();
    }
}
