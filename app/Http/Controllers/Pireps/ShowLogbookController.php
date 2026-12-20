<?php

namespace App\Http\Controllers\Pireps;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Models\Enums\PirepState;
use App\Models\FlightLog;
use App\Models\Pirep;
use App\Models\Rank;
use App\Services\Pireps\DescribeFlight;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ShowLogbookController extends Controller
{
    public const PER_PAGE = 20;

    /**
     * The pilot's flown flights, newest first, grouped by month on the page,
     * with career totals and an optional search and tours-only filter. The
     * map view also gets the routes flown (deferred) and, when it asks for
     * it, one flight's recorded track.
     */
    public function __invoke(Request $request): Response
    {
        $userId = (int) Auth::id();
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'tours' => $request->boolean('tours'),
        ];

        return Inertia::render('Crew/Logbook', [
            'filters' => $filters,
            'stats' => $this->stats($userId),
            'months' => $this->months($userId, $filters),
            'flights' => Inertia::scroll(fn () => $this->flights($userId, $filters)
                ->paginate(self::PER_PAGE)
                ->through(fn (Pirep $p) => $this->row($p))),
            'routes' => Inertia::defer(fn () => $this->routes($userId, $filters)),
            'selectedFlight' => Inertia::optional(fn () => $this->selectedFlight($userId, (string) $request->query('flight', ''))),
        ]);
    }

    /**
     * Each airport pair flown, either way round, with how often: the map
     * draws busier routes thicker.
     *
     * @param  array{search: string, tours: bool}  $filters
     * @return array<int, array<string, mixed>>
     */
    protected function routes(int $userId, array $filters): array
    {
        $pairs = DB::query()
            ->fromSub($this->flights($userId, $filters)->reorder()->getQuery(), 'f')
            ->selectRaw('LEAST(departure_airport_id, arrival_airport_id) as a, GREATEST(departure_airport_id, arrival_airport_id) as b, COUNT(*) as flights')
            ->groupBy('a', 'b')
            ->orderByDesc('flights')
            ->orderBy('a')
            ->orderBy('b')
            ->get();

        $airports = Airport::whereIn('id', $pairs->pluck('a')->merge($pairs->pluck('b'))->unique())
            ->get(['id', 'identifier', 'lat', 'lon'])
            ->keyBy('id');

        return $pairs
            ->filter(fn ($p) => $airports->has($p->a) && $airports->has($p->b))
            ->map(fn ($p) => [
                'from' => $this->point($airports[$p->a]),
                'to' => $this->point($airports[$p->b]),
                'flights' => (int) $p->flights,
            ])
            ->values()
            ->all();
    }

    /**
     * One of the pilot's flights for the map: the recorded track, the
     * direct line's ends and the touchdown point.
     *
     * @return array<string, mixed>|null
     */
    protected function selectedFlight(int $userId, string $id): ?array
    {
        $p = Pirep::with('depAirport:id,identifier,lat,lon', 'arrAirport:id,identifier,lat,lon')
            ->where('id', $id)
            ->where('user_id', $userId)
            ->whereIn('state', [PirepState::ACCEPTED, PirepState::REVIEW])
            ->first();
        if (! $p) {
            return null;
        }

        return [
            'id' => $p->id,
            'from' => $this->point($p->depAirport),
            'to' => $this->point($p->arrAirport),
            'track' => FlightLog::where('pirep_id', $p->id)
                ->orderBy('created_at')
                ->get(['lat', 'lon'])
                ->map(fn (FlightLog $log) => [(float) $log->lon, (float) $log->lat])
                ->all(),
            'touchdown' => $p->landing_lat !== null && $p->landing_lon !== null && (float) $p->landing_rate != 0
                ? [(float) $p->landing_lon, (float) $p->landing_lat]
                : null,
        ];
    }

    /** @return array{icao: string, lat: float, lon: float} */
    protected function point(Airport $airport): array
    {
        return ['icao' => $airport->identifier, 'lat' => (float) $airport->lat, 'lon' => (float) $airport->lon];
    }

    /**
     * The pilot's logbook entries (accepted, or waiting for review) matching
     * the filters, each with the net of the pilot's own transactions as `pay`.
     *
     * @param  array{search: string, tours: bool}  $filters
     * @return Builder<Pirep>
     */
    protected function flights(int $userId, array $filters): Builder
    {
        $pay = DB::table('user_accounts')
            ->select('flight_id', DB::raw('SUM(total) as pay'))
            ->where('user_id', $userId)
            ->groupBy('flight_id');

        return Pirep::query()
            // Both relations use aircraft_id; row() picks the one the flight used.
            ->with('depAirport:id,identifier,name', 'arrAirport:id,identifier,name', 'tour:id,title', 'aircraft.fleet', 'rental.fleet')
            ->select('pireps.*', DB::raw('COALESCE(pay.pay, 0) as pay'))
            ->leftJoinSub($pay, 'pay', 'pay.flight_id', '=', 'pireps.id')
            ->where('pireps.user_id', $userId)
            ->whereIn('pireps.state', [PirepState::ACCEPTED, PirepState::REVIEW])
            ->when($filters['tours'], fn (Builder $q) => $q->whereNotNull('pireps.tour_id'))
            ->when($filters['search'] !== '', function (Builder $q) use ($filters) {
                $term = '%'.$filters['search'].'%';
                $airport = fn (Builder $a) => $a->where('identifier', 'like', $term)->orWhere('name', 'like', $term);
                $q->where(fn (Builder $w) => $w
                    ->whereHas('depAirport', $airport)
                    ->orWhereHas('arrAirport', $airport)
                    ->orWhere(fn (Builder $o) => $o->where('pireps.is_rental', false)
                        ->whereHas('aircraft', fn (Builder $a) => $a->where('registration', 'like', $term)))
                    ->orWhere(fn (Builder $r) => $r->where('pireps.is_rental', true)
                        ->whereHas('rental', fn (Builder $a) => $a->where('registration', 'like', $term))));
            })
            ->orderByDesc('pireps.submitted_at');
    }

    /** @return array<string, mixed> */
    protected function row(Pirep $p): array
    {
        $aircraft = $p->is_rental ? $p->rental : $p->aircraft;
        $rate = $p->landing_rate === null || (float) $p->landing_rate == 0 ? null : abs((float) $p->landing_rate);

        return [
            'id' => $p->id,
            'submittedAt' => $p->submitted_at ? Carbon::parse($p->submitted_at)->toIso8601String() : null,
            'inReview' => (int) $p->state === PirepState::REVIEW,
            'departure' => ['icao' => $p->depAirport?->identifier, 'name' => $p->depAirport?->name],
            'arrival' => ['icao' => $p->arrAirport?->identifier, 'name' => $p->arrAirport?->name],
            'aircraft' => $aircraft ? [
                'registration' => $aircraft->registration,
                'type' => $aircraft->fleet?->name,
            ] : null,
            'tour' => $p->tour?->title,
            'flightTime' => $p->flight_time === null ? null : (int) $p->flight_time,
            'distance' => (int) $p->distance,
            'landingRate' => $rate,
            'landingBand' => $rate === null ? null : DescribeFlight::band($rate),
            'score' => (int) $p->score,
            'pay' => round((float) $p->pay, 2),
        ];
    }

    /**
     * Totals for each month with matching flights, so a month heading is
     * right before all its flights have been scrolled in.
     *
     * @param  array{search: string, tours: bool}  $filters
     * @return array<int, array<string, mixed>>
     */
    protected function months(int $userId, array $filters): array
    {
        return DB::query()
            ->fromSub($this->flights($userId, $filters)->reorder()->getQuery(), 'f')
            ->selectRaw("DATE_FORMAT(submitted_at, '%Y-%m') as month, COUNT(*) as flights, COALESCE(SUM(flight_time), 0) as minutes, SUM(pay) as pay")
            ->groupBy('month')
            ->orderByDesc('month')
            ->get()
            ->map(fn ($m) => [
                'month' => $m->month,
                'flights' => (int) $m->flights,
                'minutes' => (int) $m->minutes,
                'pay' => round((float) $m->pay, 2),
            ])
            ->all();
    }

    /**
     * Career totals over every logbook flight (accepted or in review), so
     * they agree with the list; unaffected by the filters.
     *
     * @return array<string, mixed>
     */
    protected function stats(int $userId): array
    {
        $totals = Pirep::where('user_id', $userId)
            ->whereIn('state', [PirepState::ACCEPTED, PirepState::REVIEW])
            ->selectRaw('COUNT(*) as flights, COALESCE(SUM(flight_time), 0) as minutes, COALESCE(SUM(distance), 0) as distance, COALESCE(MAX(distance), 0) as longest')
            ->selectRaw('SUM(submitted_at >= ?) as this_month', [now()->startOfMonth()])
            ->toBase()
            ->first();

        $user = Auth::user();
        $flights = (int) $totals->flights;

        return [
            'flights' => $flights,
            'flightsThisMonth' => (int) $totals->this_month,
            'minutes' => (int) $totals->minutes,
            'averageMinutes' => $flights > 0 ? (int) round($totals->minutes / $flights) : null,
            'points' => (int) $user->points,
            'rank' => Rank::find($user->rank_id)?->name,
            'distance' => (int) $totals->distance,
            'longest' => (int) $totals->longest,
        ];
    }
}
