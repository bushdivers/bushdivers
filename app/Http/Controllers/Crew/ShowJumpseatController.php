<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Services\Airports\CalcCostOfJumpseat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ShowJumpseatController extends Controller
{
    public function __construct(protected CalcCostOfJumpseat $calcCostOfJumpseat)
    {
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): Response
    {
        $user = Auth::user();
        $user->load('location');
        $hubs = Airport::hub()
            ->withRangeTo($user->location)
            ->where('id', '!=', $user->location->id ?? 0)
            ->when($user->location, fn ($q) => $q->orderBy('distance'))
            ->get()
            ->each(fn (Airport $hub) => $hub->setAttribute(
                'fare',
                $user->location ? $this->calcCostOfJumpseat->between($user->location, $hub)['cost'] : null
            ));

        return Inertia::render('Crew/Jumpseat', ['user' => $user, 'hubs' => $hubs]);
    }
}
