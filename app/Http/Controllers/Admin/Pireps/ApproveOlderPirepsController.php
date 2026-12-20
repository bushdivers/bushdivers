<?php

namespace App\Http\Controllers\Admin\Pireps;

use App\Http\Controllers\Controller;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ApproveOlderPirepsController extends Controller
{
    /** The ages a reviewer can pick, in days. */
    public const DAYS = [7, 14, 30];

    /**
     * Approves every PIREP that has waited for review longer than the given
     * number of days. Pay was already made when they were filed.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $days = (int) $request->validate(['days' => ['required', 'integer', Rule::in(self::DAYS)]])['days'];

        $approved = Pirep::query()
            ->where('state', PirepState::REVIEW)
            ->where('submitted_at', '<', now()->subDays($days))
            ->update(['state' => PirepState::ACCEPTED]);

        return redirect()->back()->with(['success' => "Approved {$approved} ".($approved === 1 ? 'PIREP' : 'PIREPs')]);
    }
}
