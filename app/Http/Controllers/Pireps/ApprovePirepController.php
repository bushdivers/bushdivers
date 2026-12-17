<?php

namespace App\Http\Controllers\Pireps;

use App\Models\Enums\PirepState;
use App\Models\Pirep;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ApprovePirepController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $pirep = Pirep::findOrFail($request->pirep_id);
        if ((int) $pirep->state !== PirepState::REVIEW) {
            return redirect()->back()->with(['error' => 'Only a PIREP waiting for review can be approved']);
        }

        $pirep->state = PirepState::ACCEPTED;
        $pirep->save();

        return redirect()->back()->with(['success' => 'Pirep approved']);
    }
}
