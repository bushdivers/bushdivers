<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Enums\PirepState;
use App\Models\Enums\TripStatus;
use App\Models\Pirep;
use App\Models\Rental;
use App\Models\Trip;
use App\Services\Aircraft\GetAvailableAircraft;
use App\Services\Trips\DescribeTrip;
use App\Services\Weather\GetMetarForAirport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ShowDashboardController extends Controller
{
    protected const NEARBY_AIRCRAFT_LIMIT = 3;
    protected const RECENT_FLIGHTS_LIMIT = 3;

    public function __construct(
        protected GetAvailableAircraft $getAvailableAircraft,
        protected GetMetarForAirport $getMetarForAirport,
        protected DescribeTrip $describeTrip,
    ) {
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): Response
    {
        $userId = Auth::id();
        $location = Airport::find(Auth::user()->current_airport_id);

        $available = $location ? $this->getAvailableAircraft->execute($location, $userId) : collect();

        return Inertia::render('Crew/Dashboard', [
            'nearbyAircraft' => $this->nearbyAircraft($available, $userId),
            'nearbyAircraftTotal' => $available->count(),
            'recentFlights' => $this->recentFlights($userId),
            'weather' => Inertia::defer(fn () => $location ? $this->weather($location) : null),
            // The trip planned or being flown leads Home with its next leg.
            'trip' => $this->activeTrip($userId),
        ]);
    }

    /** @return array<string, mixed>|null */
    protected function activeTrip(int $userId): ?array
    {
        $trip = Trip::where('user_id', $userId)->whereIn('status', TripStatus::current())->first();

        return $trip ? $this->describeTrip->execute($trip) : null;
    }

    /**
     * The first few aircraft the pilot can fly from their current airport.
     *
     * @param  Collection<int, Aircraft|Rental>  $available
     * @return array<int, array<string, mixed>>
     */
    protected function nearbyAircraft(Collection $available, int $userId): array
    {
        return $available
            ->take(self::NEARBY_AIRCRAFT_LIMIT)
            ->map(fn (Aircraft|Rental $aircraft) => [
                'id' => $aircraft->id,
                'registration' => $aircraft->registration,
                'type' => $aircraft->fleet?->name,
                'source' => match (true) {
                    $aircraft instanceof Rental => 'rental',
                    (int) $aircraft->owner_id === $userId => 'owned',
                    default => 'fleet',
                },
                'rentalCostPerHour' => $aircraft instanceof Rental ? (float) $aircraft->fleet?->rental_cost : null,
            ])
            ->values()
            ->all();
    }

    /**
     * The pilot's latest accepted flights, with the net total of their own
     * transactions for each flight (the "pilot total" on the logbook page).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function recentFlights(int $userId): array
    {
        $pilotTotal = DB::table('user_accounts')
            ->selectRaw('COALESCE(SUM(total), 0)')
            ->whereColumn('flight_id', 'pireps.id')
            ->where('user_id', $userId);

        return Pirep::with('depAirport:id,identifier', 'arrAirport:id,identifier')
            ->select('pireps.id', 'departure_airport_id', 'arrival_airport_id', 'submitted_at')
            ->selectSub($pilotTotal, 'pilot_total')
            ->where('user_id', $userId)
            ->where('state', PirepState::ACCEPTED)
            ->orderByDesc('submitted_at')
            ->limit(self::RECENT_FLIGHTS_LIMIT)
            ->get()
            ->map(fn (Pirep $pirep) => [
                'id' => $pirep->id,
                'departure' => $pirep->depAirport?->identifier,
                'arrival' => $pirep->arrAirport?->identifier,
                'submittedAt' => $pirep->submitted_at ? Carbon::parse($pirep->submitted_at)->toIso8601String() : null,
                'pilotTotal' => round((float) $pirep->pilot_total, 2),
            ])
            ->all();
    }

    /**
     * Flight category and wind at the pilot's airport, from the cached METAR.
     *
     * @return array<string, mixed>|null
     */
    protected function weather(Airport $location): ?array
    {
        $metar = $this->getMetarForAirport->getPrimaryMetar($location);
        if (! $metar) {
            return null;
        }

        return [
            'station' => $metar['icao'] ?? null,
            'flightCategory' => $metar['flight_category'] ?? null,
            'windDegrees' => $metar['wind']['degrees'] ?? null,
            'windKts' => $metar['wind']['speed_kts'] ?? null,
            'gustKts' => $metar['wind']['gust_kts'] ?? null,
        ];
    }
}
