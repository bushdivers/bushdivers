<?php

namespace App\Http\Controllers\Contracts;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Gives one of the pilot's own contracts back, so another pilot can take
 * it. A fuel contract is cancelled instead, and its fuel goes back on sale
 * where it was loaded. A custom route is the pilot's own, so it is deleted.
 */
class ReleaseContractController extends Controller
{
    public function __invoke(Contract $contract): RedirectResponse
    {
        if ($contract->user_id === null || (int) $contract->user_id !== (int) Auth::id()) {
            return redirect()->back()->with(['error' => 'You can only remove your own contracts']);
        }

        if ($contract->active_pirep) {
            return redirect()->back()->with(['error' => 'Contract is in progress']);
        }

        if ($contract->is_fuel) {
            $contract->depAirport->adjustFuel($contract->fuel_type, $contract->fuel_qty);
            $contract->delete();

            return redirect()->back()->with(['success' => 'Fuel contract cancelled']);
        }

        if ($contract->is_custom) {
            $contract->delete();

            return redirect()->back()->with(['success' => 'Custom route deleted']);
        }

        $contract->is_available = true;
        $contract->user_id = null;
        $contract->save();
        $contract->trips()->detach();
        Cache::forget($contract->dep_airport_id.'-contracts');

        return redirect()->back()->with(['success' => 'Contract removed from My contracts']);
    }
}
