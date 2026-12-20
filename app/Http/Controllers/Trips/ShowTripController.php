<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\Trips\DescribeTrip;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Step 3: the whole trip leg by leg, and the next leg to dispatch. */
class ShowTripController extends Controller
{
    public function __invoke(Trip $trip, DescribeTrip $describeTrip): Response
    {
        Gate::authorize('view', $trip);

        return Inertia::render('Trips/Show', [
            'trip' => $describeTrip->execute($trip),
        ]);
    }
}
