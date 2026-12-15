<?php

namespace App\Http\Controllers\Rentals;

use App\Http\Controllers\Controller;
use App\Models\Fleet;
use App\Services\Rentals\CanRentAt;
use App\Services\Rentals\StartRental;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RentAircraftController extends Controller
{
    public function __construct(protected StartRental $startRental, protected CanRentAt $canRentAt)
    {
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $fleet = Fleet::findOrFail($request->aircraft);
        $location = Auth::user()->location;

        if (!$this->canRentAt->execute($fleet, $location)) {
            return redirect()->back()->with(['error' => 'This aircraft cannot be rented here']);
        }

        if ($this->startRental->execute($fleet->id, Auth::user()->id, $location->identifier)) {
            return redirect()->route('aircraft.mine')->with(['success' => 'Aircraft rented']);
        } else {
            $minimum = number_format($this->startRental->minimumCharge($fleet));

            return redirect()->back()->with(['error' => "You need \${$minimum} in your balance to cover the minimum charge"]);
        }
    }
}
