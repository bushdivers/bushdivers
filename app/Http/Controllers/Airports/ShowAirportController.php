<?php

namespace App\Http\Controllers\Airports;

use App\Http\Controllers\Controller;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Contract;
use App\Models\Enums\AircraftStatus;
use App\Models\Rental;
use App\Services\Contracts\GetAvailableContracts;
use App\Services\Contracts\TopUpContracts;
use App\Services\Weather\GetMetarForAirport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ShowAirportController extends Controller
{
    public function __construct(
        protected GetMetarForAirport $getMetarForAirport,
        protected GetAvailableContracts $getAvailableContracts,
        protected TopUpContracts $topUpContracts,
    ) {
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, $icao = null): Response | RedirectResponse
    {
        // No ICAO: the pilot's own airport (Find contracts, and links from the help).
        if (!$icao) {
            $here = $request->user()?->location?->identifier;

            return $here
                ? redirect()->route('airport', $here)
                : redirect()->back()->with(['error' => 'Airport not found']);
        }

        $icao = strtoupper($icao);
        $airport = Airport::where('identifier', $icao)->first();

        if (!$airport) {
            return redirect()->back()->with(['error' => 'Airport not found']);
        }

        $nearestFuel = Airport::inRangeOf($airport, 2, 500)->fuel()->orderBy('distance')->limit(5)->get();
        $aircraft = Aircraft::with(['fleet', 'location'])
            ->whereIn('owner_id', [Aircraft::FLEET_OWNER, Auth::id()])
            ->where('status', AircraftStatus::ACTIVE)
            ->get()
            ->makeHidden(['maintenance_status', 'total_condition']);

        $rental = Rental::with(['fleet', 'location'])
            ->where('user_id', Auth::id())
            ->where('is_active', true)
            ->get();

        $aircraft = $aircraft->toBase()->merge($rental);

        // Opening the page never writes (it can be prefetched): when the
        // airport is low, the page asks for more with contracts.generate.
        $contracts = $this->getAvailableContracts->execute($airport, Auth::user());

        $userContracts = Contract::with(['depAirport', 'currentAirport', 'arrAirport'])
            ->where(fn ($q) => $q->where('user_id', Auth::id())->orWhere(fn ($q) => $q->whereNull('user_id')->where('is_shared', true)))
            ->where('is_completed', false)
            ->orderBy('distance')
            ->get();

        return Inertia::render('Airports/AirportDetail', [
            'airport' => $airport,
            'aircraft' => $aircraft,
            'contracts' => $contracts,
            'needsContracts' => $this->topUpContracts->isNeeded($airport, $contracts->count()),
            'metar' => Inertia::defer(fn () => $this->getMetarForAirport->getPrimaryMetar($airport) ?? null),
            'fuel' => $nearestFuel,
            'userContracts' => $userContracts,
        ]);
    }
}
