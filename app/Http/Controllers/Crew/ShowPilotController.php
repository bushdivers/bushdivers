<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Models\Rank;
use App\Models\User;
use App\Services\Awards\ListAwardProgress;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShowPilotController extends Controller
{
    public const RECENT_FLIGHTS = 5;

    public function __construct(protected ListAwardProgress $listAwardProgress)
    {
    }

    /**
     * A pilot's profile, which any signed-in member can see: who they are,
     * career totals, rank, awards and recent flights. Never their email or
     * money. A pilot who has hidden their profile shows only their name and
     * rank to others; admins and the pilot themselves still see it all.
     */
    public function __invoke(Request $request, User $user): Response
    {
        /** @var User $viewer */
        $viewer = $request->user();
        $isOwn = $viewer->id === $user->id;
        $rank = Rank::find($user->rank_id);
        $pilot = [
            'id' => $user->id,
            'pilotId' => $user->pilot_id,
            'name' => $user->private_name,
            'rank' => $rank ? ['id' => $rank->id, 'name' => $rank->name, 'image' => $rank->image] : null,
        ];

        if (! $isOwn && ! $viewer->is_admin && ! $user->profile_public) {
            return Inertia::render('Crew/Pilot', ['pilot' => $pilot, 'isOwn' => false, 'isPrivate' => true]);
        }

        $user->loadMissing('location:id,identifier,name');

        return Inertia::render('Crew/Pilot', [
            'pilot' => $pilot + [
                'location' => $user->location ? ['icao' => $user->location->identifier, 'name' => $user->location->name] : null,
                'memberSince' => $user->created_at?->toIso8601String(),
                'bio' => $user->bio,
                'country' => $user->country,
                'simulator' => $user->simulator?->label(),
                'discord' => $user->discord_username,
                'msfs' => $user->msfs_username,
                'volanta' => $user->volanta_username,
                'profilePublic' => (bool) $user->profile_public,
                'email' => $isOwn ? $user->email : null,
            ],
            'isOwn' => $isOwn,
            'isPrivate' => false,
            'stats' => $this->stats($user),
            'ranks' => Rank::orderBy('id')->get(['id', 'name', 'image', 'hours', 'points'])
                ->map(fn (Rank $r) => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'image' => $r->image,
                    'hours' => (int) $r->hours,
                    'points' => (int) $r->points,
                ]),
            'awards' => $this->listAwardProgress->execute($user),
            'recentFlights' => $this->recentFlights($user),
        ]);
    }

    /**
     * Career totals. Flights, hours and points are the counters ranks and
     * awards are judged on; distance and the average landing come from the
     * logbook.
     *
     * @return array<string, int|null>
     */
    protected function stats(User $user): array
    {
        $totals = Pirep::where('user_id', $user->id)
            ->whereIn('state', [PirepState::ACCEPTED, PirepState::REVIEW])
            ->selectRaw('COALESCE(SUM(distance), 0) as distance')
            ->selectRaw('AVG(CASE WHEN landing_rate <> 0 THEN ABS(landing_rate) END) as landing')
            ->toBase()
            ->first();

        return [
            'flights' => (int) $user->flights,
            'minutes' => (int) $user->flights_time,
            'points' => (int) $user->points,
            'distance' => (int) $totals->distance,
            'averageLanding' => $totals->landing === null ? null : (int) round((float) $totals->landing),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function recentFlights(User $user): array
    {
        return Pirep::where('user_id', $user->id)
            ->whereIn('state', [PirepState::ACCEPTED, PirepState::REVIEW])
            // Both relations use aircraft_id; the flight used one of them.
            ->with('depAirport:id,identifier', 'arrAirport:id,identifier', 'aircraft.fleet:id,type', 'rental.fleet:id,type')
            ->reorder('submitted_at', 'desc')
            ->limit(self::RECENT_FLIGHTS)
            ->get()
            ->map(fn (Pirep $p) => [
                'id' => $p->id,
                'from' => $p->depAirport?->identifier,
                'to' => $p->arrAirport?->identifier,
                'type' => ($p->is_rental ? $p->rental : $p->aircraft)?->fleet?->type,
                'submittedAt' => $p->submitted_at ? Carbon::parse($p->submitted_at)->toIso8601String() : null,
            ])
            ->all();
    }
}
