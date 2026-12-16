<?php

namespace App\Http\Controllers\Trips;

use App\Http\Controllers\Controller;
use App\Models\Enums\TripStatus;
use App\Models\Trip;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/** The pilot's trips: the one being flown, then drafts, then recent completed ones. */
class ShowTripsController extends Controller
{
    public function __invoke(): Response
    {
        $trips = Trip::with('stops.airport:id,identifier')
            ->withCount('contracts')
            ->where('user_id', Auth::id())
            ->orderByRaw("FIELD(status, 'active', 'draft', 'completed')")
            ->latest('updated_at')
            ->limit(30)
            ->get()
            ->map(fn (Trip $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'status' => $t->status,
                'route' => $t->stops->pluck('airport.identifier')->values(),
                'contracts' => $t->contracts_count,
                'updated_at' => $t->updated_at,
            ]);

        return Inertia::render('Trips/Index', [
            'trips' => $trips,
            'hasActive' => $trips->contains('status', TripStatus::ACTIVE),
        ]);
    }
}
