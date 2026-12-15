<?php

namespace App\Services\Admin;

use App\Models\Enums\PirepState;
use App\Models\Pirep;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * PIREPs for the admin list: those waiting for review (manual PIREPs,
 * oldest first) or every filed one (newest first), with what a reviewer
 * needs to judge them.
 */
class ListPirepsForReview
{
    /** Average speeds above cruise by more than this look wrong. */
    public const SPEED_MARGIN = 1.25;

    /** Flown distances below the direct distance by more than this look wrong. */
    public const DISTANCE_MARGIN = 0.9;

    public function execute(string $view, string $search, int $perPage): LengthAwarePaginator
    {
        $page = $this->query($view, $search)->paginate($perPage);
        $ids = $page->getCollection()->pluck('id')->all();
        $loads = $this->loads($ids);
        $pay = $this->pay($ids);

        return $page->through(fn (Pirep $p) => $this->row($p, $loads[$p->id] ?? null, $pay[$p->id.':'.$p->user_id] ?? 0.0));
    }

    /** @return Builder<Pirep> */
    protected function query(string $view, string $search): Builder
    {
        return Pirep::query()
            ->with('pilot:id,name', 'depAirport:id,identifier,name,lat,lon', 'arrAirport:id,identifier,name,lat,lon', 'aircraft.fleet', 'rental.fleet')
            ->when(
                $view === 'review',
                fn ($q) => $q->where('state', PirepState::REVIEW)->orderBy('submitted_at'),
                fn ($q) => $q->whereIn('state', [PirepState::ACCEPTED, PirepState::REVIEW])->orderByDesc('submitted_at'),
            )
            ->when($search !== '', function ($q) use ($search) {
                $id = preg_replace('/^P-/i', '', $search);
                $pilotNumber = preg_match('/^BDV0*(\d+)$/i', $search, $m) ? (int) $m[1] : null;
                $q->where(fn ($q) => $q
                    ->where('id', 'like', $id.'%')
                    ->orWhereHas('pilot', fn ($u) => $u->where('name', 'like', '%'.$search.'%'))
                    ->orWhereHas('depAirport', fn ($a) => $a->where('identifier', $search))
                    ->orWhereHas('arrAirport', fn ($a) => $a->where('identifier', $search))
                    ->when($pilotNumber, fn ($q) => $q->orWhere('user_id', $pilotNumber)));
            });
    }

    /**
     * Passengers and cargo weight carried on each PIREP.
     *
     * @param  array<int, string>  $ids
     * @return array<string, array{pax: int, payload: int}>
     */
    protected function loads(array $ids): array
    {
        return DB::table('pirep_cargos')
            ->join('contracts', 'contracts.id', '=', 'pirep_cargos.contract_cargo_id')
            ->whereIn('pirep_cargos.pirep_id', $ids)
            ->groupBy('pirep_cargos.pirep_id')
            ->selectRaw('pirep_cargos.pirep_id, coalesce(sum(contracts.pax), 0) as pax, coalesce(sum(contracts.payload), 0) as payload')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->pirep_id => ['pax' => (int) $r->pax, 'payload' => (int) $r->payload]])
            ->all();
    }

    /**
     * What each flight paid its pilot, net of their fees and penalties, as
     * the logbook shows it. Keyed by "pirep id:user id".
     *
     * @param  array<int, string>  $ids
     * @return array<string, float>
     */
    protected function pay(array $ids): array
    {
        return DB::table('user_accounts')
            ->whereIn('flight_id', $ids)
            ->groupBy('flight_id', 'user_id')
            ->selectRaw('flight_id, user_id, sum(total) as pay')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->flight_id.':'.$r->user_id => round((float) $r->pay, 2)])
            ->all();
    }

    /** @param  array{pax: int, payload: int}|null  $load */
    protected function row(Pirep $p, ?array $load, float $pay): array
    {
        $ac = $p->is_rental ? $p->rental : $p->aircraft;
        $fleet = $ac?->fleet;
        $direct = $p->depAirport && $p->arrAirport ? (int) round($p->depAirport->distanceTo($p->arrAirport)) : null;
        $speed = $p->flight_time > 0 ? (int) round($p->distance / ($p->flight_time / 60)) : null;

        return [
            'id' => $p->id,
            'state' => (int) $p->state === PirepState::REVIEW ? 'review' : 'accepted',
            'isManual' => (bool) $p->is_manual,
            'submittedAt' => $p->submitted_at ? Carbon::parse($p->submitted_at)->toIso8601String() : null,
            'pilot' => $p->pilot ? ['id' => $p->pilot->id, 'pilotId' => $p->pilot->pilot_id, 'name' => $p->pilot->private_name] : null,
            'from' => $p->depAirport?->identifier,
            'to' => $p->arrAirport?->identifier,
            'aircraft' => $ac ? ['registration' => $ac->registration, 'type' => $fleet?->type, 'name' => $fleet ? trim($fleet->manufacturer.' '.$fleet->name) : null, 'isRental' => (bool) $p->is_rental] : null,
            'flightTime' => $p->flight_time === null ? null : (int) $p->flight_time,
            'distance' => (int) $p->distance,
            'directDistance' => $direct,
            'plannedFuel' => (float) $p->planned_fuel,
            'fuelUsed' => $p->fuel_used === null ? null : (float) $p->fuel_used,
            'landingRate' => $p->is_manual ? null : (int) round((float) $p->landing_rate),
            'load' => $load ?? ['pax' => 0, 'payload' => 0],
            'pay' => $pay,
            'checks' => [
                'speed' => [
                    'average' => $speed,
                    'cruise' => $fleet?->cruise_speed ? (int) $fleet->cruise_speed : null,
                    'tooFast' => $speed !== null && $fleet?->cruise_speed > 0 && $speed > $fleet->cruise_speed * self::SPEED_MARGIN,
                ],
                'shortDistance' => $direct !== null && $p->distance < $direct * self::DISTANCE_MARGIN,
            ],
        ];
    }
}
