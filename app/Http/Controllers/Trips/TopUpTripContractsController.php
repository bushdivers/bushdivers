<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\Trips\TopUpTripContracts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Tops up contracts where the trip search looks. The Load page calls this
 * when it opens with `search.needs_contracts`, so loading it never writes.
 */
class TopUpTripContractsController extends Controller
{
    public function __invoke(Request $request, Trip $trip, TopUpTripContracts $topUpTripContracts): RedirectResponse
    {
        Gate::authorize('view', $trip);
        $request->validate([
            'scope' => ['required', 'in:leg,trip,anywhere'],
            'icao' => ['nullable', 'string', 'max:10'],
        ]);

        $topUpTripContracts->execute($trip, Auth::user(), $request->string('scope'), $request->input('icao'));

        return redirect()->back();
    }
}
