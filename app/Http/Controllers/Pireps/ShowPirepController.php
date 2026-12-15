<?php

namespace App\Http\Controllers\Pireps;

use App\Http\Controllers\Controller;
use App\Models\AccountLedger;
use App\Models\Airport;
use App\Models\Contract;
use App\Models\Enums\AirlineTransactionTypes;
use App\Models\Enums\PirepState;
use App\Models\Enums\TransactionTypes;
use App\Models\FlightLog;
use App\Models\Pirep;
use App\Models\PirepCargo;
use App\Models\Point;
use App\Services\Pireps\DescribeFlight;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ShowPirepController extends Controller
{
    public function __construct(protected DescribeFlight $describeFlight)
    {
    }

    /**
     * One flight from the pilot's logbook: the route flown, the landing,
     * what was carried, and what it paid.
     */
    public function __invoke(Request $request, string $pirep): Response
    {
        $p = Pirep::with('depAirport', 'arrAirport', 'tour')
            ->where('id', $pirep)
            ->where('user_id', Auth::id())
            ->whereIn('state', [PirepState::ACCEPTED, PirepState::REVIEW])
            ->firstOrFail();
        // Both relations use aircraft_id; load only the one this flight used.
        $p->load($p->is_rental ? 'rental.fleet' : 'aircraft.fleet');

        $logs = FlightLog::where('pirep_id', $p->id)->orderBy('created_at')->get();

        $cargoIds = PirepCargo::where('pirep_id', $p->id)->pluck('contract_cargo_id');
        $cargo = Contract::with('depAirport:id,identifier', 'arrAirport:id,identifier')
            ->whereIn('id', $cargoIds)
            ->get()
            ->map(fn (Contract $c) => [
                'id' => $c->id,
                'cargo_type' => $c->cargo_type->value,
                'cargo' => $c->cargo,
                'cargo_qty' => $c->cargo_qty,
                'payload' => $c->payload,
                'contract_value' => (float) $c->contract_value,
                'distance' => (int) $c->distance,
                'from' => $c->depAirport?->identifier,
                'to' => $c->arrAirport?->identifier,
            ]);

        $pilotLines = DB::table('user_accounts')
            ->where('flight_id', $p->id)
            ->where('user_id', Auth::id())
            ->orderBy('id')
            ->get()
            ->map(fn ($row) => [
                'label' => $this->pilotLabel((int) $row->type),
                'total' => round((float) $row->total, 2),
            ]);

        $companyLines = AccountLedger::where('pirep_id', $p->id)
            ->orderBy('id')
            ->get()
            ->map(fn (AccountLedger $row) => [
                'label' => $this->companyLabel((int) $row->transaction_type),
                'total' => round((float) $row->total, 2),
            ]);

        return Inertia::render('Crew/LogbookDetail', [
            'flight' => [
                'id' => $p->id,
                'inReview' => (int) $p->state === PirepState::REVIEW,
                'isManual' => (bool) $p->is_manual,
                'submittedAt' => $this->iso($p->submitted_at),
                'blockOff' => $this->iso($p->block_off_time),
                'blockOn' => $this->iso($p->block_on_time),
                'flightTime' => $p->flight_time === null ? null : (int) $p->flight_time,
                'distance' => (int) $p->distance,
                'fuelUsed' => $p->fuel_used === null ? null : (float) $p->fuel_used,
                'score' => (int) $p->score,
                'departure' => $this->airport($p->depAirport),
                'arrival' => $this->airport($p->arrAirport),
                'aircraft' => $this->aircraft($p),
                'tour' => $p->tour ? ['id' => $p->tour->id, 'title' => $p->tour->title] : null,
                'landing' => $this->landing($p),
            ],
            'track' => $logs->map(fn (FlightLog $log) => [(float) $log->lon, (float) $log->lat])->all(),
            'narrative' => $this->describeFlight->execute($p, $logs),
            'cargo' => $cargo,
            'points' => Point::where('pirep_id', $p->id)
                ->where('points', '>', 0)
                ->orderBy('id')
                ->get()
                ->map(fn (Point $point) => ['label' => $point->type_name, 'points' => (int) $point->points]),
            'pilotLines' => $pilotLines,
            'pilotTotal' => round($pilotLines->sum('total'), 2),
            'companyLines' => $companyLines,
            'companyTotal' => round($companyLines->sum('total'), 2),
        ]);
    }

    /** @return array{icao: string, name: string, lat: float, lon: float} */
    protected function airport(Airport $airport): array
    {
        return [
            'icao' => $airport->identifier,
            'name' => $airport->name,
            'lat' => (float) $airport->lat,
            'lon' => (float) $airport->lon,
        ];
    }

    /** @return array<string, mixed>|null */
    protected function aircraft(Pirep $p): ?array
    {
        $aircraft = $p->is_rental ? $p->rental : $p->aircraft;
        if (! $aircraft) {
            return null;
        }

        return [
            // Only fleet and owned aircraft have a page to link to.
            'id' => $p->is_rental ? null : $aircraft->id,
            'registration' => $aircraft->registration,
            'type' => trim(($aircraft->fleet?->manufacturer ?? '').' '.($aircraft->fleet?->name ?? '')),
            'source' => match (true) {
                $p->is_rental => 'rental',
                (int) $aircraft->owner_id === (int) $p->user_id => 'owned',
                default => 'fleet',
            },
        ];
    }

    /** @return array<string, mixed>|null */
    protected function landing(Pirep $p): ?array
    {
        // Manual pireps store a landing rate of 0 and nothing else.
        if ($p->landing_rate === null || (float) $p->landing_rate == 0) {
            return null;
        }

        return [
            'rate' => abs((float) $p->landing_rate),
            'band' => DescribeFlight::band($p->landing_rate),
            'pitch' => $p->landing_pitch === null ? null : (float) $p->landing_pitch,
            'bank' => $p->landing_bank === null ? null : (float) $p->landing_bank,
            'unusualBank' => $p->landing_bank !== null && abs((float) $p->landing_bank) > DescribeFlight::UNUSUAL_BANK,
            'lat' => $p->landing_lat === null ? null : (float) $p->landing_lat,
            'lon' => $p->landing_lon === null ? null : (float) $p->landing_lon,
        ];
    }

    protected function pilotLabel(int $type): string
    {
        return match ($type) {
            TransactionTypes::FlightPay => 'Flight pay',
            TransactionTypes::ContractPenalty => 'Contract penalty',
            TransactionTypes::FuelPenalty => 'Fuel penalty',
            TransactionTypes::Bonus => 'Bonus',
            TransactionTypes::Rental => 'Rental fee',
            TransactionTypes::FlightFeesFuel => 'Fuel',
            TransactionTypes::FlightFeesGround => 'Ground handling',
            TransactionTypes::FlightFeesLanding => 'Landing fee',
            default => 'Other',
        };
    }

    protected function companyLabel(int $type): string
    {
        return match ($type) {
            AirlineTransactionTypes::AircraftRentalFee => 'Aircraft rental',
            AirlineTransactionTypes::AircraftMaintenanceFee => 'Maintenance',
            AirlineTransactionTypes::GroundHandlingFees => 'Ground handling',
            AirlineTransactionTypes::LandingFees => 'Landing fee',
            AirlineTransactionTypes::FuelFees => 'Fuel',
            AirlineTransactionTypes::ContractIncome => 'Contract income',
            AirlineTransactionTypes::ContractExpenditure => 'Pilot pay',
            default => 'Other',
        };
    }

    protected function iso(mixed $date): ?string
    {
        return $date ? Carbon::parse($date)->toIso8601String() : null;
    }
}
