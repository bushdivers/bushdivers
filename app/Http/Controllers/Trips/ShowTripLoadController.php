<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\Trips\DescribeTrip;
use App\Services\Trips\FindTripContracts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Step 2 of planning a trip: the load on each leg, and contracts to add.
 * The search is deferred and reloaded on its own as its filters change.
 */
class ShowTripLoadController extends Controller
{
    public function __invoke(Request $request, Trip $trip, DescribeTrip $describeTrip, FindTripContracts $findTripContracts): Response
    {
        Gate::authorize('view', $trip);

        $described = $describeTrip->execute($trip);
        $legCount = count($described['legs']);
        $search = [
            'scope' => in_array($request->query('scope'), ['leg', 'trip', 'anywhere'], true)
                ? $request->query('scope')
                : ($legCount > 0 ? 'leg' : 'trip'),
            'leg' => min(max($request->integer('leg', $described['reached']), $described['reached']), max(0, $legCount - 1)),
            'radius' => in_array($request->integer('radius'), FindTripContracts::RADII, true) ? $request->integer('radius') : 25,
            'icao' => $request->string('icao')->upper()->trim()->value(),
        ];

        return Inertia::render('Trips/Load', [
            'trip' => $described,
            'search' => $search,
            'radii' => FindTripContracts::RADII,
            'candidates' => Inertia::defer(fn () => $findTripContracts->execute(
                $trip,
                Auth::user(),
                $search['scope'],
                $search['leg'],
                $search['radius'],
                $search['icao'] ?: null,
            )),
        ]);
    }
}
