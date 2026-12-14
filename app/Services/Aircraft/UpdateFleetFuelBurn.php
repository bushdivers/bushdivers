<?php

namespace App\Services\Aircraft;

use App\Models\Enums\PirepState;
use App\Models\Fleet;
use Illuminate\Support\Facades\DB;

/**
 * Sets each aircraft type's fuel burn (US gallons per hour) from the flights
 * pilots have flown in it: the median over accepted flights, so a few odd
 * reports don't skew it. Types with too few flights are left as they are.
 */
class UpdateFleetFuelBurn
{
    /** Shorter flights are mostly taxi and climb, which burn differently. */
    public const MIN_MINUTES = 20;

    /** Fewer flights than this and the median isn't worth trusting. */
    public const MIN_FLIGHTS = 10;

    /**
     * The median burn per fleet, for fleets with enough flights.
     *
     * @return array<int, float> gallons per hour, by fleet id
     */
    public function medians(): array
    {
        return DB::table('pireps')
            ->leftJoin('aircraft', fn ($join) => $join
                ->on('aircraft.id', '=', 'pireps.aircraft_id')
                ->where('pireps.is_rental', false))
            ->leftJoin('rentals', fn ($join) => $join
                ->on('rentals.id', '=', 'pireps.aircraft_id')
                ->where('pireps.is_rental', true))
            ->where('pireps.state', PirepState::ACCEPTED)
            ->where('pireps.flight_time', '>=', self::MIN_MINUTES)
            ->where('pireps.fuel_used', '>', 0)
            ->selectRaw('COALESCE(aircraft.fleet_id, rentals.fleet_id) as fleet_id')
            ->selectRaw('pireps.fuel_used / pireps.flight_time * 60 as gph')
            ->get()
            ->whereNotNull('fleet_id')
            ->groupBy('fleet_id')
            ->filter(fn ($flights) => $flights->count() >= self::MIN_FLIGHTS)
            ->map(fn ($flights) => round((float) $flights->median('gph'), 1))
            ->all();
    }

    /** @return int the number of fleets updated */
    public function execute(): int
    {
        $medians = $this->medians();

        foreach ($medians as $fleetId => $gph) {
            Fleet::whereKey($fleetId)->update(['fuel_consumption' => $gph]);
        }

        return count($medians);
    }
}
