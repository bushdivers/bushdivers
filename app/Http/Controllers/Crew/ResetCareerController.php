<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Services\User\ResetCareer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ResetCareerController extends Controller
{
    protected ResetCareer $resetCareer;
    public function __construct(ResetCareer $resetCareer)
    {
        $this->resetCareer = $resetCareer;
    }
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $hasFlight = Pirep::where('user_id', $request->user()->id)
            ->whereIn('state', [PirepState::DISPATCH, PirepState::IN_PROGRESS])
            ->exists();
        if ($hasFlight) {
            return redirect()->back()->with(['error' => 'Finish or cancel your flight before resetting your career']);
        }

        $this->resetCareer->execute($request->user()->id);
        return redirect()->back()->with(['success' => 'Career reset successfully.']);
    }
}
