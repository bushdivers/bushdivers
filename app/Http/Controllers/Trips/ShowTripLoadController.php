<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Models\Trip;
use App\Services\Trips\DescribeTrip;
use App\Services\Trips\FindTripContracts;
use App\Services\Trips\TopUpTripContracts;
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
    public function __construct(
        protected DescribeTrip $describeTrip,
        protected FindTripContracts $findTripContracts,
        protected TopUpTripContracts $topUpTripContracts,
    ) {
    }

    public function __invoke(Request $request, Trip $trip): Response
    {
        Gate::authorize('view', $trip);

        $described = $this->describeTrip->execute($trip);
        $legCount = count($described['legs']);
        $search = [
            'scope' => in_array($request->query('scope'), ['leg', 'trip', 'anywhere'], true)
                ? $request->query('scope')
                : ($legCount > 0 ? 'leg' : 'trip'),
            'leg' => min(max($request->integer('leg', $described['reached']), $described['reached']), max(0, $legCount - 1)),
            'radius' => in_array($request->integer('radius'), FindTripContracts::RADII, true) ? $request->integer('radius') : 25,
            'icao' => $request->string('icao')->upper()->trim()->value(),
        ];
        $search += $this->searchState($trip, $search);

        return Inertia::render('Trips/Load', [
            'trip' => $described,
            'search' => $search,
            'radii' => FindTripContracts::RADII,
            'candidates' => Inertia::defer(fn () => $this->findTripContracts->execute(
                $trip,
                Auth::user(),
                $search['scope'],
                $search['leg'],
                $search['radius'],
                $search['icao'] ?: null,
            )),
        ]);
    }

    /**
     * Whether a searched ICAO is an airport, and whether the airports the
     * search uses are low on contracts. The page then asks for more with
     * trips.top-up, as Find contracts does, so loading this page never writes.
     *
     * @param  array<string, mixed>  $search
     * @return array{airport_found: bool, needs_contracts: bool}
     */
    protected function searchState(Trip $trip, array $search): array
    {
        $icao = $search['icao'] ?: null;
        $found = $search['scope'] !== 'anywhere' || ! $icao || Airport::where('identifier', $icao)->exists();

        return [
            'airport_found' => $found,
            'needs_contracts' => (bool) $this->topUpTripContracts->needed($trip, Auth::user(), $search['scope'], $icao),
        ];
    }
}
