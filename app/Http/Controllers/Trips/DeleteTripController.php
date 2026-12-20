<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Deletes a trip. Its contracts stay taken, in My contracts. */
class DeleteTripController extends Controller
{
    public function __invoke(Trip $trip): RedirectResponse
    {
        Gate::authorize('delete', $trip);

        $trip->delete();

        return redirect()->route('trips.index')->with(['success' => 'Trip deleted; its contracts are still in My contracts']);
    }
}
