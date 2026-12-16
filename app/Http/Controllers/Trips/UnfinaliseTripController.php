<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Sets a planned trip back to draft, before any leg is flown. */
class UnfinaliseTripController extends Controller
{
    public function __invoke(Trip $trip): RedirectResponse
    {
        Gate::authorize('update', $trip);
        $trip->markEdited();

        return redirect()->back();
    }
}
