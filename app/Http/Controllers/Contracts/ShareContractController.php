<?php

namespace App\Http\Controllers\Contracts;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Gives one of the pilot's own contracts to the community: anyone can then
 * fly it, so it leaves the pilot's trips.
 */
class ShareContractController extends Controller
{
    public function __invoke(Contract $contract): RedirectResponse
    {
        if ($contract->user_id === null || (int) $contract->user_id !== (int) Auth::id()) {
            return redirect()->back()->with(['error' => 'You can only share your own contracts']);
        }

        if ($contract->active_pirep) {
            return redirect()->back()->with(['error' => 'Contract is in progress']);
        }

        $contract->user_id = null;
        $contract->is_shared = true;
        $contract->save();
        $contract->trips()->detach();

        return redirect()->back()->with(['success' => 'Contract shared with other pilots']);
    }
}
