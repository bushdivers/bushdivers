<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Http\Requests\TripRequest;
use App\Models\Airport;
use App\Models\Contract;
use App\Models\Trip;
use App\Services\Trips\EditTripRoute;
use App\Services\Trips\FindPlanningAircraft;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Starts a draft trip from the pilot's airport, optionally with a first contract. */
class CreateTripController extends Controller
{
    public function __invoke(TripRequest $request, FindPlanningAircraft $findPlanningAircraft, EditTripRoute $editTripRoute): RedirectResponse
    {
        $user = Auth::user();
        $airport = Airport::findOrFail($user->current_airport_id);
        $aircraft = $findPlanningAircraft->execute($airport, $user->id, $request->string('aircraft'), $request->integer('fleet_variant_id'));
        if (!$aircraft) {
            return redirect()->back()->with(['error' => 'That aircraft is not available here']);
        }

        $trip = DB::transaction(function () use ($user, $airport, $aircraft, $request) {
            $trip = Trip::create([
                'user_id' => $user->id,
                'name' => $request->string('name')->trim()->value() ?: $airport->identifier.' trip',
                ...$aircraft,
            ]);
            $trip->stops()->create(['position' => 0, 'airport_id' => $airport->id]);

            return $trip;
        });

        if ($request->integer('contract')) {
            $contract = Contract::find($request->integer('contract'));
            $error = $contract ? $editTripRoute->addContract($trip, $contract, $user) : 'That contract is no longer available';
            if ($error) {
                return redirect()->route('trips.load', $trip)->with(['error' => $error]);
            }
        }

        return redirect()->route('trips.load', $trip);
    }
}
