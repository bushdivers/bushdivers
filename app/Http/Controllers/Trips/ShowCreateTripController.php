<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Models\Contract;
use App\Services\Aircraft\GetAvailableAircraft;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Step 1 of planning a trip: choose the aircraft to plan with, from those
 * the pilot could dispatch now. A trip can start from a contract
 * (?contract=ID), which the aircraft list is then judged against.
 */
class ShowCreateTripController extends Controller
{
    public function __invoke(Request $request, GetAvailableAircraft $getAvailableAircraft): Response
    {
        $airport = Airport::findOrFail(Auth::user()->current_airport_id);
        $contract = $request->integer('contract')
            ? Contract::with(['currentAirport', 'arrAirport'])
                ->where('is_completed', false)
                ->where(fn ($q) => $q->where('is_available', true)->orWhere('user_id', Auth::id()))
                ->find($request->integer('contract'))
            : null;

        return Inertia::render('Trips/Create', [
            'airport' => $airport,
            'aircraft' => $getAvailableAircraft->execute($airport, Auth::id()),
            'contract' => $contract,
            'trip' => null,
        ]);
    }
}
