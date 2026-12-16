<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\Enums\TripStatus;
use App\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Finalises a draft: it becomes the pilot's planned trip, ready to dispatch
 * leg by leg. Only one trip can be planned or flying at a time.
 */
class FinaliseTripController extends Controller
{
    public function __invoke(Trip $trip): RedirectResponse
    {
        Gate::authorize('update', $trip);

        if ($trip->status !== TripStatus::DRAFT) {
            return redirect()->back();
        }
        if (! $trip->aircraft_id || $trip->stops()->count() < 2) {
            return redirect()->back()->with(['error' => 'Add an aircraft and at least one leg first']);
        }

        $current = Trip::where('user_id', $trip->user_id)
            ->whereIn('status', TripStatus::current())
            ->whereKeyNot($trip->id)
            ->first();
        if ($current) {
            $state = $current->status === TripStatus::ACTIVE ? 'flying' : 'planned';

            return redirect()->back()->with(['error' => "{$current->name} is already {$state}. Finish it, set it back to draft or delete it first."]);
        }

        $trip->update(['status' => TripStatus::PLANNED]);

        return redirect()->back()->with(['success' => 'Plan finalised. Dispatch leg 1 when you are ready.']);
    }
}
