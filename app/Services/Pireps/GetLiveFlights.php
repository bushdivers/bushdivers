<?php

namespace App\Services\Pireps;

use App\Models\Contract;
use App\Models\Enums\CargoType;
use App\Models\Enums\PirepState;
use App\Models\FlightLog;
use App\Models\Pirep;
use App\Models\PirepCargo;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Location\Coordinate;

/**
 * Flights in progress (or dispatched) shaped for the live map page.
 */
class GetLiveFlights
{
    /** Trails are thinned to about this many points per flight. */
    public const MAX_TRAIL_POINTS = 100;

    public function __construct(protected LiveFlightProgress $progress)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function execute(?CarbonInterface $now = null): array
    {
        $now ??= now();

        $pireps = Pirep::with(['depAirport', 'arrAirport', 'pilot', 'latestLog'])
            ->whereIn('state', [PirepState::DISPATCH, PirepState::IN_PROGRESS])
            ->get()
            ->filter(fn (Pirep $p) => $p->depAirport && $p->arrAirport && $p->pilot);

        [$rentals, $owned] = $pireps->partition(fn (Pirep $p) => $p->is_rental);
        $owned->load('aircraft.fleet');
        $rentals->load('rental.fleet');

        $ids = $pireps->pluck('id');
        $trails = $this->trails($ids);
        $cargo = $this->cargo($ids);

        return $pireps
            ->map(fn (Pirep $pirep) => $this->shape($pirep, $trails, $cargo, $now))
            ->sortBy('callsign')
            ->values()
            ->all();
    }

    /**
     * @param  Collection<string, list<array{0: float, 1: float}>>  $trails
     * @param  Collection<string, array<string, mixed>>  $cargo
     * @return array<string, mixed>
     */
    protected function shape(Pirep $pirep, Collection $trails, Collection $cargo, CarbonInterface $now): array
    {
        $dep = $pirep->depAirport;
        $arr = $pirep->arrAirport;
        $log = $pirep->latestLog;

        $started = $pirep->state !== PirepState::DISPATCH
            && $pirep->current_lat !== null && $pirep->current_lon !== null;
        $position = $started
            ? new Coordinate((float) $pirep->current_lat, (float) $pirep->current_lon)
            : null;

        $verticalSpeed = $log ? (float) $log->vs : null;
        $groundSpeed = $log ? (float) $log->ground_speed : null;

        $progress = $this->progress->execute(
            (int) $pirep->state,
            (int) $pirep->status,
            $dep,
            $arr,
            $position,
            $verticalSpeed,
            $groundSpeed,
            $now,
        );

        $aircraft = $pirep->is_rental ? $pirep->rental : $pirep->aircraft;

        return [
            'id' => $pirep->id,
            'callsign' => $pirep->pilot->pilot_id,
            'pilot' => $pirep->pilot->private_name,
            'isTour' => $pirep->tour_id !== null,
            'phase' => $progress['phase'],
            'departure' => $this->airport($dep),
            'arrival' => $this->airport($arr),
            'position' => [
                'lat' => $position ? $position->getLat() : (float) $dep->lat,
                'lon' => $position ? $position->getLng() : (float) $dep->lon,
                'heading' => $started ? (int) $pirep->current_heading : null,
            ],
            'altitudeFt' => $started ? (int) $pirep->current_altitude : null,
            'groundSpeedKts' => $started ? (int) round($groundSpeed ?? (float) $pirep->current_indicated_speed) : null,
            'verticalSpeedFpm' => $started && $verticalSpeed !== null ? (int) round($verticalSpeed) : null,
            'flownNm' => $progress['flownNm'],
            'toGoNm' => $progress['toGoNm'],
            'progress' => $progress['progress'],
            'etaAt' => $progress['etaAt']?->toIso8601String(),
            'departedAt' => $pirep->block_off_time ? Carbon::parse($pirep->block_off_time)->toIso8601String() : null,
            'aircraft' => $aircraft ? [
                'type' => $aircraft->fleet?->name,
                'registration' => $aircraft->registration,
            ] : null,
            'cargo' => $cargo->get($pirep->id, ['weightLb' => 0, 'pax' => 0, 'items' => []]),
            'trail' => $trails->get($pirep->id, []),
        ];
    }

    /** @return array{icao: string, name: string, lat: float, lon: float} */
    protected function airport($airport): array
    {
        return [
            'icao' => $airport->identifier,
            'name' => $airport->name,
            'lat' => (float) $airport->lat,
            'lon' => (float) $airport->lon,
        ];
    }

    /**
     * Logged positions per flight as [lon, lat], thinned to MAX_TRAIL_POINTS.
     *
     * @return Collection<string, list<array{0: float, 1: float}>>
     */
    protected function trails(Collection $ids): Collection
    {
        return FlightLog::whereIn('pirep_id', $ids)
            ->orderBy('id')
            ->get(['pirep_id', 'lat', 'lon'])
            ->groupBy('pirep_id')
            ->map(function (Collection $logs) {
                $step = (int) max(1, ceil($logs->count() / self::MAX_TRAIL_POINTS));
                $points = $logs->filter(fn ($log, $i) => $i % $step === 0);
                // Always end the trail at the latest position.
                $points->put($logs->keys()->last(), $logs->last());

                return $points
                    ->map(fn ($log) => [(float) $log->lon, (float) $log->lat])
                    ->values()
                    ->all();
            });
    }

    /**
     * Cargo on board per flight, from its contracts.
     *
     * @return Collection<string, array<string, mixed>>
     */
    protected function cargo(Collection $ids): Collection
    {
        $links = PirepCargo::whereIn('pirep_id', $ids)->get(['pirep_id', 'contract_cargo_id']);
        $contracts = Contract::with(['depAirport:id,identifier', 'arrAirport:id,identifier'])
            ->whereIn('id', $links->pluck('contract_cargo_id'))
            ->get()
            ->keyBy('id');

        return $links->groupBy('pirep_id')->map(function (Collection $rows) use ($contracts) {
            $items = $rows
                ->map(fn ($row) => $contracts->get($row->contract_cargo_id))
                ->filter()
                ->values();

            return [
                'weightLb' => (int) $items->where('cargo_type', CargoType::Cargo)->sum('cargo_qty'),
                'pax' => (int) $items->where('cargo_type', CargoType::Passenger)->sum('cargo_qty'),
                'items' => $items->map(fn (Contract $c) => [
                    'id' => $c->id,
                    'name' => $c->cargo,
                    'qty' => (int) $c->cargo_qty,
                    'type' => $c->cargo_type === CargoType::Passenger ? 'pax' : 'lb',
                    'from' => $c->depAirport?->identifier,
                    'to' => $c->arrAirport?->identifier,
                ])->all(),
            ];
        });
    }
}
