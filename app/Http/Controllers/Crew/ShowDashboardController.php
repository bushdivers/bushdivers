<?php

namespace App\Http\Controllers\Crew;

use App\Http\Controllers\Controller;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Models\Rental;
use App\Services\Aircraft\GetAvailableAircraft;
use App\Services\Weather\GetMetarForAirport;
use Carbon\Carbon;
use Illuminate\Http\Request;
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
        protected GetMetarForAirport $getMetarForAirport
    ) {
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): Response
    {
        $userId = Auth::id();
        $location = Airport::find(Auth::user()->current_airport_id);

        return Inertia::render('Crew/Dashboard', [
            'nearbyAircraft' => $location ? $this->nearbyAircraft($location, $userId) : [],
            'recentFlights' => $this->recentFlights($userId),
            'weather' => Inertia::defer(fn () => $location ? $this->weather($location) : null),
        ]);
    }

    /**
     * Aircraft the pilot can fly from their current airport.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function nearbyAircraft(Airport $location, int $userId): array
    {
        return $this->getAvailableAircraft->execute($location, $userId)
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
            'windKts' => $metar['wind']['speed']['kts'] ?? null,
            'gustKts' => $metar['wind']['gust']['kts'] ?? null,
        ];
    }
}
