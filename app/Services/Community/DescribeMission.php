<?php

namespace App\Services\Community;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\CommunityJob;
use App\Models\CommunityJobContract;
use App\Models\Contract;
use App\Models\Enums\CargoType;
use App\Models\Enums\WeightConsts;
use App\Models\User;
use Carbon\Carbon;

/**
 * Shapes a community mission for the Community jobs page: its jobs, the
 * hub's ferry flights (hub missions only) and the pilots who delivered.
 *
 * A job's cargo is delivered when a contract made from it reaches the job's
 * destination; the pilot whose flight landed it gets the credit.
 */
class DescribeMission
{
    /**
     * Everything the page shows for the live mission.
     *
     * @return array<string, mixed>
     */
    public function details(CommunityJob $mission, int $userId): array
    {
        $mission->loadMissing('hubAirport');
        $hub = $mission->hubAirport;

        $jobs = CommunityJobContract::with(['departureAirport', 'arrivalAirport'])
            ->where('community_job_id', $mission->id)
            ->orderBy('id')
            ->get();

        return [
            'mission' => [
                'id' => $mission->id,
                'name' => $mission->name,
                'description' => $mission->description,
                'allowPrivate' => (bool) $mission->allow_private,
                'hub' => $hub ? [
                    ...$this->airport($hub),
                    'country' => $hub->country,
                    'flag' => $hub->flag,
                ] : null,
            ],
            'jobs' => $jobs->map(fn (CommunityJobContract $j) => [
                'id' => $j->id,
                'from' => $j->departureAirport ? $this->airport($j->departureAirport) : null,
                'to' => $j->arrivalAirport ? $this->airport($j->arrivalAirport) : null,
                'kind' => $j->cargo_type === CargoType::Passenger ? 'passenger' : 'cargo',
                'cargo' => $j->cargo,
                'qty' => (int) ($j->cargo_type === CargoType::Passenger ? $j->pax : $j->payload),
                'remaining' => (int) ($j->cargo_type === CargoType::Passenger ? $j->remaining_pax : $j->remaining_payload),
                'completed' => (bool) $j->is_completed,
                'distance' => $j->departureAirport && $j->arrivalAirport
                    ? (int) round($j->departureAirport->distanceTo($j->arrivalAirport))
                    : null,
            ])->all(),
            'ferries' => $hub ? $this->ferries($hub, $userId) : [],
            'contributors' => $this->contributors($mission, $userId),
        ];
    }

    /**
     * The most recently completed mission, for the page when none is live.
     *
     * @return array<string, mixed>|null
     */
    public function last(): ?array
    {
        $mission = CommunityJob::with('hubAirport')
            ->where('is_completed', true)
            ->orderByDesc('completed_at')
            ->first();

        if (!$mission) {
            return null;
        }

        return [
            'name' => $mission->name,
            'hub' => $mission->hubAirport ? $this->airport($mission->hubAirport) : null,
            'completedAt' => $mission->completed_at ? Carbon::parse($mission->completed_at)->toIso8601String() : null,
            'jobs' => CommunityJobContract::where('community_job_id', $mission->id)->count(),
            'pilots' => count($this->contributors($mission, 0)),
        ];
    }

    /**
     * Company aircraft flagged to be ferried to the hub, with who's flying
     * each one and how far it has to go.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function ferries(Airport $hub, int $userId): array
    {
        $aircraft = Aircraft::with(['fleet', 'location'])
            ->isFleet()
            ->where('hub_id', $hub->id)
            ->where('is_ferry', true)
            ->orderBy('registration')
            ->get();

        $pilots = User::whereIn('id', $aircraft->pluck('ferry_user_id')->filter())
            ->get()
            ->keyBy('id');

        return $aircraft->map(function (Aircraft $a) use ($hub, $pilots, $userId) {
            $pilot = $a->ferry_user_id ? $pilots->get($a->ferry_user_id) : null;

            return [
                'id' => $a->id,
                'registration' => $a->registration,
                'type' => $a->fleet?->type,
                'name' => $a->fleet?->name,
                'location' => $a->location ? $this->airport($a->location) : null,
                'distance' => $a->location ? (int) round($a->location->distanceTo($hub)) : null,
                'pilot' => $pilot ? ['pilotId' => $pilot->pilot_id, 'name' => $pilot->private_name] : null,
                'isMe' => $a->ferry_user_id !== null && (int) $a->ferry_user_id === $userId,
            ];
        })->all();
    }

    /**
     * Pilots who delivered the mission's cargo, ranked by weight delivered
     * (passengers at the standard person weight), then by flights.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function contributors(CommunityJob $mission, int $userId): array
    {
        $rows = Contract::query()
            ->join('community_job_contracts', 'community_job_contracts.id', '=', 'contracts.community_job_contract_id')
            ->join('pireps', 'pireps.id', '=', 'contracts.completed_pirep')
            ->where('community_job_contracts.community_job_id', $mission->id)
            ->where('contracts.is_completed', true)
            ->groupBy('pireps.user_id')
            ->select('pireps.user_id')
            ->selectRaw('SUM(CASE WHEN contracts.cargo_type = ? THEN contracts.cargo_qty ELSE 0 END) as cargo', [CargoType::Cargo->value])
            ->selectRaw('SUM(CASE WHEN contracts.cargo_type = ? THEN contracts.cargo_qty ELSE 0 END) as pax', [CargoType::Passenger->value])
            ->selectRaw('COUNT(DISTINCT pireps.id) as flights')
            ->selectRaw('MAX(contracts.completed_at) as last_delivery')
            ->get();

        $users = User::whereIn('id', $rows->pluck('user_id'))->get()->keyBy('id');

        return $rows
            ->filter(fn ($r) => $users->has($r->user_id))
            ->map(fn ($r) => [
                'pilotId' => $users[$r->user_id]->pilot_id,
                'name' => $users[$r->user_id]->private_name,
                'cargo' => (int) $r->cargo,
                'pax' => (int) $r->pax,
                'flights' => (int) $r->flights,
                'lastDelivery' => $r->last_delivery ? Carbon::parse($r->last_delivery)->toIso8601String() : null,
                'isMe' => (int) $r->user_id === $userId,
                'weight' => (int) $r->cargo + (int) $r->pax * WeightConsts::PERSON_WEIGHT,
            ])
            ->sort(fn ($a, $b) => [$b['weight'], $b['flights']] <=> [$a['weight'], $a['flights']])
            ->values()
            ->map(function (array $c, int $i) {
                unset($c['weight']);

                return ['rank' => $i + 1, ...$c];
            })
            ->all();
    }

    /** @return array<string, mixed> */
    protected function airport(Airport $a): array
    {
        return [
            'icao' => $a->identifier,
            'name' => $a->name,
            'lat' => (float) $a->lat,
            'lon' => (float) $a->lon,
        ];
    }
}
