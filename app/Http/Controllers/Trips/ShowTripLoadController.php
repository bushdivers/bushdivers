<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Models\Trip;
use App\Services\Contracts\GetAvailableContracts;
use App\Services\Contracts\TopUpContracts;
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
    public function __construct(
        protected DescribeTrip $describeTrip,
        protected FindTripContracts $findTripContracts,
        protected GetAvailableContracts $getAvailableContracts,
        protected TopUpContracts $topUpContracts,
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
        $search += $this->searchedAirport($search);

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
     * For an airport search: whether the airport exists, and whether it is low
     * on contracts. The page then asks for more with contracts.generate, as
     * Find contracts does, so loading this page never writes.
     *
     * @param  array<string, mixed>  $search
     * @return array{airport_found: bool, needs_contracts: bool}
     */
    protected function searchedAirport(array $search): array
    {
        if ($search['scope'] !== 'anywhere' || $search['icao'] === '') {
            return ['airport_found' => true, 'needs_contracts' => false];
        }

        $airport = Airport::where('identifier', $search['icao'])->first();
        if (! $airport) {
            return ['airport_found' => false, 'needs_contracts' => false];
        }

        $count = $this->getAvailableContracts->execute($airport, Auth::user())->count();

        return ['airport_found' => true, 'needs_contracts' => $this->topUpContracts->isNeeded($airport, $count)];
    }
}
