<?php

namespace App\Http\Controllers\Rentals;

use App\Http\Controllers\Controller;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Models\Rental;
use App\Services\Rentals\EndRental;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EndRentalController extends Controller
{
    public function __construct(protected EndRental $endRental)
    {
    }

    /**
     * Return one of the pilot's rentals, charging any return charges.
     */
    public function __invoke(Request $request, $id): RedirectResponse
    {
        $rental = Rental::where('id', $id)
            ->where('user_id', Auth::id())
            ->where('is_active', true)
            ->firstOrFail();

        $inFlight = Pirep::where('is_rental', true)
            ->where('aircraft_id', $rental->id)
            ->whereIn('state', [PirepState::DISPATCH, PirepState::IN_PROGRESS])
            ->exists();
        if ($inFlight) {
            return redirect()->back()->with(['error' => 'Finish or cancel the flight before returning the aircraft']);
        }

        $charged = $this->endRental->execute($rental);

        return redirect()->back()->with([
            'success' => $charged > 0
                ? 'Aircraft returned. Return charges: $'.number_format($charged, 2)
                : 'Aircraft returned',
        ]);
    }
}
