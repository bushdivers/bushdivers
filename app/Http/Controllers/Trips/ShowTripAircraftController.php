<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\Enums\TripStatus;
use App\Models\Trip;
use App\Services\Aircraft\GetAvailableAircraft;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Step 1 again, for a trip already planned: change the aircraft, from those
 * the pilot could dispatch at the trip's start. Only before it's flown; a
 * planned trip goes back to draft.
 */
class ShowTripAircraftController extends Controller
{
    public function __invoke(Trip $trip, GetAvailableAircraft $getAvailableAircraft): Response|RedirectResponse
    {
        Gate::authorize('update', $trip);
        if (! in_array($trip->status, [TripStatus::DRAFT, TripStatus::PLANNED], true)) {
            return redirect()->route('trips.show', $trip)
                ->with(['error' => 'The aircraft can only change before the first leg is dispatched']);
        }

        $start = $trip->stops()->with('airport')->firstOrFail()->airport;

        return Inertia::render('Trips/Create', [
            'airport' => $start,
            'aircraft' => $getAvailableAircraft->execute($start, Auth::id()),
            'contract' => null,
            'trip' => $trip->only('id', 'name', 'aircraft_id', 'is_rental', 'fleet_variant_id') + [
                'contracts' => $trip->contracts()->count(),
            ],
        ]);
    }
}
