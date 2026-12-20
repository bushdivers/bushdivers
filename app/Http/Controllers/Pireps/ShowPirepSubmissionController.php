<?php

namespace App\Http\Controllers\Pireps;

use App\Models\Aircraft;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Models\Rental;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ShowPirepSubmissionController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): Response
    {
        $pirep = Pirep::with(['depAirport', 'arrAirport'])
            ->where('user_id', Auth::user()->id)
            ->whereIn('state', [PirepState::DISPATCH, PirepState::IN_PROGRESS])
            ->firstOrFail();

        $aircraft = $pirep->is_rental
            ? Rental::with('fleet')->find($pirep->aircraft_id)
            : Aircraft::with('fleet')->find($pirep->aircraft_id);

        return Inertia::render('Pireps/Submission', [
            'pirep' => $pirep,
            'aircraft' => $aircraft,
        ]);
    }
}
