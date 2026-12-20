<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Models\Enums\TransactionTypes;
use App\Services\Airports\CalcCostOfJumpseat;
use App\Services\Finance\AddUserTransaction;
use App\Services\User\UpdateUserLocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ProcessJumpseatController extends Controller
{
    public function __construct(
        protected UpdateUserLocation $updateUserLocation,
        protected AddUserTransaction $addUserTransaction,
        protected CalcCostOfJumpseat $calcCostOfJumpseat
    ) {
    }


    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'icao' => 'required|exists:airports,identifier',
        ]);

        $user = Auth::user();
        if ($validated['icao'] === $user->location->identifier) {
            return redirect()->back()->with(['error' => 'You are already at this airport']);
        }

        $jump = $this->calcCostOfJumpseat->execute($user->location->identifier, $validated['icao']);
        $cost = $jump['cost'];

        if ($cost > 0 && $cost > $user->balance) {
            throw ValidationException::withMessages([
                'icao' => 'You don’t have enough in your balance for this ticket.',
            ]);
        }

        $this->updateUserLocation->execute($validated['icao'], $user->id);
        if ($cost > 0) {
            $this->addUserTransaction->execute($user->id, TransactionTypes::Jumpseat, -$cost);
        }

        $message = $cost > 0
            ? 'You’re now at '.$validated['icao'].'. $'.number_format($cost, 2).' has been taken from your balance.'
            : 'You’re now at '.$validated['icao'].'. Hub to hub seats are free.';

        return redirect()->back()->with(['success' => $message]);
    }
}
