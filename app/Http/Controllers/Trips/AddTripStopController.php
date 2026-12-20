<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Models\Trip;
use App\Services\Trips\EditTripRoute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/** Adds an airport to a trip, before the stop at `position` (or at the end). */
class AddTripStopController extends Controller
{
    public function __invoke(Request $request, Trip $trip, EditTripRoute $editTripRoute): RedirectResponse
    {
        Gate::authorize('update', $trip);
        $request->validate([
            'icao' => ['required', 'string', 'max:10'],
            'position' => ['nullable', 'integer', 'min:1'],
        ]);

        $airport = Airport::forUser(Auth::user())->whereClosed(false)
            ->where('identifier', strtoupper(trim($request->string('icao'))))
            ->first();
        if (!$airport) {
            return redirect()->back()->withErrors(['icao' => 'Airport not found']);
        }

        $error = $editTripRoute->addStop($trip, $airport, $request->integer('position', PHP_INT_MAX));

        return $error
            ? redirect()->back()->withErrors(['icao' => $error])
            : redirect()->back();
    }
}
