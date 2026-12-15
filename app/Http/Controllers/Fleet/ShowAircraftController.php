<?php

namespace App\Http\Controllers\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Aircraft;
use App\Models\AircraftEngine;
use App\Models\Enums\MaintenanceTypes;
use App\Models\Enums\PirepState;
use App\Models\MaintenanceLog;
use App\Models\Pirep;
use App\Services\Aircraft\CalcAircraftEarnings;
use App\Services\Aircraft\CalcAircraftSalePrice;
use App\Services\Aircraft\CalcMaintenanceQuote;
use App\Services\Aircraft\DescribeAircraftHealth;
use App\Services\Pireps\DescribeFlight;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ShowAircraftController extends Controller
{
    protected const RECENT_FLIGHTS_LIMIT = 5;

    public function __construct(
        protected DescribeAircraftHealth $describeAircraftHealth,
        protected CalcMaintenanceQuote $calcMaintenanceQuote,
        protected CalcAircraftSalePrice $calcAircraftSalePrice,
        protected CalcAircraftEarnings $calcAircraftEarnings
    ) {
    }

    /**
     * One aircraft: where it is, its health and upkeep, its specs and recent
     * flights, and what its owner (or a fleet manager) can do with it.
     */
    public function __invoke(Request $request, $id): Response
    {
        $aircraft = Aircraft::with('fleet', 'engines', 'maintenance', 'location', 'hub', 'lastVariant', 'fleet.defaultVariant')
            ->findOrFail($id);
        $user = Auth::user();

        $isMine = $aircraft->owner_id !== null && $aircraft->owner_id === $user->id;
        $isFleet = $aircraft->owner_id === 0;
        $isFleetManager = $user->hasRole('fleet_manager');
        $canManage = $isMine || ($isFleet && $isFleetManager);

        $flights = Pirep::where('aircraft_id', $aircraft->id)
            ->where('is_rental', false)
            ->whereIn('state', [PirepState::ACCEPTED, PirepState::REVIEW]);
        $variant = $aircraft->lastVariant ?? $aircraft->fleet->defaultVariant;
        $active = Pirep::where('aircraft_id', $aircraft->id)
            ->where('is_rental', false)
            ->whereIn('state', [PirepState::DISPATCH, PirepState::IN_PROGRESS])
            ->value('state');

        return Inertia::render('Fleet/Aircraft', [
            'aircraft' => [
                'id' => $aircraft->id,
                'registration' => $aircraft->registration,
                'type' => $aircraft->fleet->type,
                'name' => trim($aircraft->fleet->manufacturer.' '.$aircraft->fleet->name),
                'imageUrl' => $aircraft->fleet->image_url ?: null,
                'source' => match (true) {
                    $isFleet => 'fleet',
                    $isMine => 'owned',
                    $aircraft->owner_id === null => 'forSale',
                    default => 'private',
                },
                'location' => $aircraft->location ? [
                    'icao' => $aircraft->location->identifier,
                    'name' => $aircraft->location->name,
                    'lat' => (float) $aircraft->location->lat,
                    'lon' => (float) $aircraft->location->lon,
                ] : null,
                'hub' => $aircraft->hub ? ['icao' => $aircraft->hub->identifier, 'name' => $aircraft->hub->name] : null,
                'fuelOnboard' => (float) $aircraft->fuel_onboard,
                'fuelCapacity' => $variant ? (int) $variant->fuel_capacity : null,
                'fuelType' => (int) $aircraft->fleet->fuel_type,
                'airframeMins' => (int) $aircraft->flight_time_mins,
                'health' => $this->describeAircraftHealth->execute($aircraft),
                'flight' => $active === null ? null : ((int) $active === PirepState::IN_PROGRESS ? 'flying' : 'filed'),
            ],
            'specs' => [
                'variant' => $variant?->name,
                'seats' => $variant ? (int) $variant->pax_capacity : null,
                'payload' => $variant ? (int) $variant->cargo_capacity : null,
                'fuelCapacity' => $variant ? (int) $variant->fuel_capacity : null,
                'range' => $variant ? (int) $variant->range : null,
                'cruise' => (int) $aircraft->fleet->cruise_speed,
                'burn' => (float) $aircraft->fleet->fuel_consumption,
            ],
            'stats' => [
                'flights' => (clone $flights)->count(),
                'distance' => (int) (clone $flights)->sum('distance'),
                'earned' => $isMine ? $this->calcAircraftEarnings->forAircraft($user->id, $aircraft->id) : null,
            ],
            'recentFlights' => (clone $flights)
                ->with('depAirport:id,identifier', 'arrAirport:id,identifier')
                ->orderByDesc('submitted_at')
                ->limit(self::RECENT_FLIGHTS_LIMIT)
                ->get()
                ->map(fn (Pirep $p) => [
                    'id' => $p->id,
                    'departure' => $p->depAirport?->identifier,
                    'arrival' => $p->arrAirport?->identifier,
                    'submittedAt' => $p->submitted_at ? Carbon::parse($p->submitted_at)->toIso8601String() : null,
                    'flightTime' => $p->flight_time === null ? null : (int) $p->flight_time,
                    'distance' => $p->distance === null ? null : (int) $p->distance,
                    'landingBand' => (float) $p->landing_rate == 0 ? null : DescribeFlight::band($p->landing_rate),
                    'isMine' => $p->user_id === $user->id,
                ]),
            'maintenanceLog' => $aircraft->maintenance->map(fn (MaintenanceLog $log) => [
                'id' => $log->id,
                'type' => (int) $log->maintenance_type,
                'engine' => $log->engine_id ? $aircraft->engines->firstWhere('id', $log->engine_id)?->engine_no : null,
                'cost' => (float) $log->cost,
                'date' => $log->created_at?->toIso8601String(),
            ]),
            'can' => [
                'manage' => $canManage,
                'relocate' => $isFleet && $isFleetManager,
                'sell' => $isMine,
            ],
            'maintenance' => $canManage ? $this->maintenance($aircraft) : null,
            'salePrice' => $isMine ? $this->calcAircraftSalePrice->execute($aircraft) : null,
        ]);
    }

    /**
     * What each piece of maintenance would cost now, and whether it can be done here.
     *
     * @return array<string, mixed>
     */
    protected function maintenance(Aircraft $aircraft): array
    {
        $quote = fn (int $type, ?AircraftEngine $engine = null) => $this->calcMaintenanceQuote->execute($aircraft, $type, $engine);

        return [
            'available' => $this->calcMaintenanceQuote->availableAt($aircraft),
            'general' => $quote(MaintenanceTypes::GeneralMaintenance),
            'annual' => $quote(MaintenanceTypes::Annual),
            'engines' => $aircraft->engines->sortBy('engine_no')->map(fn (AircraftEngine $engine) => [
                'id' => $engine->id,
                'hundredHour' => $quote(MaintenanceTypes::Maintenance100hr, $engine),
                'overhaul' => $quote(MaintenanceTypes::MaintenanceTBO, $engine),
                'service' => $quote(MaintenanceTypes::EngineMaintenance, $engine),
            ])->values(),
        ];
    }
}
