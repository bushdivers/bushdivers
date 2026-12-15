<?php

namespace App\Services\Hq;

use App\Models\Aircraft;
use App\Models\Enums\AircraftState;
use App\Models\Enums\AircraftStatus;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Services\Aircraft\DescribeAircraftHealth;

/**
 * The company's own aircraft for Bush Divers HQ: where each is, what it's
 * doing, its upkeep and whether the pilot looking can fly it from where they
 * are. Aircraft being ferried by a pilot are left out, as before.
 */
class ListCompanyFleet
{
    public function __construct(protected DescribeAircraftHealth $describeAircraftHealth)
    {
    }

    /**
     * @return list<array{
     *     id: int, registration: string, name: string, seats: int, payload: int,
     *     hub: string|null, location: string|null, atHub: bool,
     *     status: 'available'|'dispatched'|'flying'|'maintenance', maintenanceReason: string|null,
     *     flight: array{pilotId: string, pilot: string, from: string|null, to: string|null}|null,
     *     airframeMins: int, nextCheckMins: int|null, condition: float, canFly: bool
     * }>
     */
    public function execute(?int $pilotAirportId = null): array
    {
        $aircraft = Aircraft::with(['fleet.defaultVariant', 'engines', 'location:id,identifier', 'hub:id,identifier'])
            ->isFleet()
            ->where('is_ferry', false)
            ->where('status', '!=', AircraftStatus::SCRAPPED)
            ->get()
            ->sortBy(fn (Aircraft $ac) => [$ac->hub?->identifier, $ac->registration])
            ->values();

        $flights = Pirep::with(['pilot', 'depAirport:id,identifier', 'arrAirport:id,identifier'])
            ->where('is_rental', false)
            ->whereIn('aircraft_id', $aircraft->pluck('id'))
            ->whereIn('state', [PirepState::DISPATCH, PirepState::IN_PROGRESS])
            ->get()
            ->keyBy('aircraft_id');

        return $aircraft->map(function (Aircraft $ac) use ($flights, $pilotAirportId) {
            $health = $this->describeAircraftHealth->execute($ac);
            $flight = $flights->get($ac->id);
            $status = $this->status($ac, $flight, $health['needsMaintenance']);
            $engines = collect($health['engines']);

            return [
                'id' => $ac->id,
                'registration' => $ac->registration,
                'name' => $ac->fleet->displayName(),
                'seats' => (int) $ac->fleet->defaultVariant?->pax_capacity,
                'payload' => (int) $ac->fleet->defaultVariant?->cargo_capacity,
                'hub' => $ac->hub?->identifier,
                'location' => $ac->location?->identifier,
                'atHub' => $ac->hub_id !== null && (int) $ac->current_airport_id === (int) $ac->hub_id,
                'status' => $status,
                'maintenanceReason' => $status === 'maintenance' ? $this->maintenanceReason($health) : null,
                'flight' => $flight ? [
                    'pilotId' => $flight->pilot?->pilot_id,
                    'pilot' => $flight->pilot?->private_name,
                    'from' => $flight->depAirport?->identifier,
                    'to' => $flight->arrAirport?->identifier,
                ] : null,
                'airframeMins' => (int) $ac->flight_time_mins,
                'nextCheckMins' => $engines->isEmpty() ? null
                    : (int) $engines->min(fn (array $e) => DescribeAircraftHealth::HOURS_100 - $e['minsSince100hr']),
                'condition' => $health['condition'],
                'canFly' => $status === 'available' && $pilotAirportId !== null && (int) $ac->current_airport_id === $pilotAirportId,
            ];
        })->all();
    }

    /** @return 'available'|'dispatched'|'flying'|'maintenance' */
    protected function status(Aircraft $ac, ?Pirep $flight, bool $needsMaintenance): string
    {
        return match (true) {
            $flight !== null && (int) $flight->state === PirepState::IN_PROGRESS => 'flying',
            $flight !== null || (int) $ac->state !== AircraftState::AVAILABLE => 'dispatched',
            $needsMaintenance || (int) $ac->status === AircraftStatus::MAINTENANCE => 'maintenance',
            default => 'available',
        };
    }

    /**
     * Why it needs maintenance, most pressing first.
     *
     * @param  array{condition: float, annual: array{overdue: bool}, engines: list<array{minsSince100hr: int, minsSinceTbo: int, tboMins: int}>}  $health
     */
    protected function maintenanceReason(array $health): string
    {
        $engines = collect($health['engines']);

        return match (true) {
            $health['condition'] <= DescribeAircraftHealth::MAINTENANCE_CONDITION => 'Condition '.round($health['condition']).'%',
            $engines->contains(fn (array $e) => $e['minsSinceTbo'] >= $e['tboMins']) => 'Engine overhaul due',
            $health['annual']['overdue'] => 'Annual inspection due',
            $engines->contains(fn (array $e) => $e['minsSince100hr'] >= DescribeAircraftHealth::HOURS_100) => '100 h check due',
            default => 'Maintenance',
        };
    }
}
