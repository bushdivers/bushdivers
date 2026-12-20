<?php

namespace App\Services\Admin;

use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * How the community is flying over the last N days, for the admin
 * dashboard. Flights are accepted or in-review PIREPs, dated by block on.
 */
class AdminDashboard
{
    public function __construct(protected int $days = 30)
    {
    }

    /** The headline tiles, with the same figures for the period before. */
    public function summary(): array
    {
        $since = $this->since();
        $before = $since->copy()->subDays($this->days);
        $now = $this->flights($since)->selectRaw('count(*) as flights, coalesce(sum(flight_time), 0) as minutes, count(distinct user_id) as pilots')->first();
        $then = $this->flights($before, $since)->selectRaw('count(*) as flights, coalesce(sum(flight_time), 0) as minutes')->first();

        $newPilots = User::query()->where('created_at', '>=', $since);
        $oldestReview = Pirep::query()->where('state', PirepState::REVIEW)->min('submitted_at');

        return [
            'flights' => (int) $now->flights,
            'flightsBefore' => (int) $then->flights,
            'hours' => round($now->minutes / 60),
            'hoursBefore' => round($then->minutes / 60),
            'activePilots' => (int) $now->pilots,
            'members' => User::query()->where('is_active', true)->count(),
            'newPilots' => (clone $newPilots)->count(),
            'newPilotsYetToFly' => $newPilots->where('flights', 0)->count(),
            'toReview' => Pirep::query()->where('state', PirepState::REVIEW)->count(),
            'oldestReviewDays' => $oldestReview ? (int) Carbon::parse($oldestReview)->diffInDays(now()) : null,
        ];
    }

    /**
     * Flights per day, oldest first, with days without flights as zero.
     *
     * @return array<int, array{date: string, flights: int}>
     */
    public function perDay(): array
    {
        $counts = $this->flights($this->since())
            ->selectRaw('date(block_on_time) as day, count(*) as n')
            ->groupBy('day')
            ->pluck('n', 'day');

        return collect(range($this->days - 1, 0))
            ->map(function (int $ago) use ($counts) {
                $date = now()->subDays($ago)->toDateString();

                return ['date' => $date, 'flights' => (int) ($counts[$date] ?? 0)];
            })
            ->all();
    }

    /** The pilots with the most flights. */
    public function topPilots(int $limit = 5): array
    {
        $rows = $this->flights($this->since())
            ->selectRaw('user_id, count(*) as flights, coalesce(sum(flight_time), 0) as minutes')
            ->groupBy('user_id')
            ->orderByDesc('flights')
            ->orderByDesc('minutes')
            ->limit($limit)
            ->get();
        $users = User::query()->whereIn('id', $rows->pluck('user_id'))->get()->keyBy('id');

        return $rows->map(fn ($r) => [
            'id' => (int) $r->user_id,
            'pilotId' => $users[$r->user_id]->pilot_id ?? null,
            'name' => $users[$r->user_id]->private_name ?? 'Unknown',
            'flights' => (int) $r->flights,
            'hours' => round($r->minutes / 60),
        ])->all();
    }

    /** The countries most flights leave from. */
    public function topCountries(int $limit = 6): array
    {
        return DB::table('pireps')
            ->join('airports', 'airports.id', '=', 'pireps.departure_airport_id')
            ->whereIn('pireps.state', [PirepState::ACCEPTED, PirepState::REVIEW])
            ->where('pireps.block_on_time', '>=', $this->since())
            ->whereNotNull('airports.country')
            ->selectRaw('airports.country, count(*) as flights')
            ->groupBy('airports.country')
            ->orderByDesc('flights')
            ->limit($limit)
            ->get()
            ->map(fn ($r) => ['country' => $r->country, 'flights' => (int) $r->flights])
            ->all();
    }

    /** Pilots by simulator, from each pilot's latest flight. */
    public function simulators(): array
    {
        return $this->share(
            $this->latestPerPilot()->countBy(fn ($p) => match ($p->sim_used) {
                'FS2024' => 'MSFS 2024',
                'FS2020' => 'MSFS 2020',
                default => 'Not reported',
            })
        );
    }

    /**
     * Pilots by Bush Tracker version, from each pilot's latest flight
     * (pilots whose latest was a manual PIREP are left out). The latest version is the highest seen; anything below the
     * three most used older versions is grouped as "Older".
     */
    public function trackerVersions(): array
    {
        $versions = $this->latestPerPilot()
            ->map(fn ($p) => self::trackerVersion($p->bt_version))
            ->filter()
            ->countBy();

        if ($versions->isEmpty()) {
            return ['latest' => null, 'versions' => [], 'behind' => 0];
        }

        $latest = $versions->keys()->sort('version_compare')->last();
        $older = $versions->except($latest)->sortDesc();
        $named = $older->take(2);
        $rest = $older->slice(2)->sum();
        $rows = collect([$latest => $versions[$latest]])->union($named);
        if ($rest > 0) {
            $rows['Older'] = $rest;
        }

        return [
            'latest' => $latest,
            'versions' => $this->share($rows, sort: false),
            'behind' => $older->sum(),
        ];
    }

    /** "BushDiversTracker/1.1.2.3" → "1.1.2.3"; manual PIREPs have none. */
    public static function trackerVersion(?string $raw): ?string
    {
        if ($raw === null || ! preg_match('/(\d+(?:\.\d+)+)/', $raw, $m)) {
            return null;
        }

        return $m[1];
    }

    protected function since(): Carbon
    {
        return now()->subDays($this->days)->startOfDay()->addDay();
    }

    /** @return Builder<Pirep> */
    protected function flights(Carbon $from, ?Carbon $to = null): Builder
    {
        return Pirep::query()
            ->whereIn('state', [PirepState::ACCEPTED, PirepState::REVIEW])
            ->where('block_on_time', '>=', $from)
            ->when($to, fn ($q) => $q->where('block_on_time', '<', $to));
    }

    /** Each active pilot's most recent flight in the period. */
    protected function latestPerPilot(): Collection
    {
        return $this->flights($this->since())
            ->orderBy('block_on_time')
            ->get(['user_id', 'sim_used', 'bt_version'])
            ->keyBy('user_id');
    }

    /** Counts as label, pilots and a whole percentage of the total. */
    protected function share(Collection $counts, bool $sort = true): array
    {
        $total = max(1, $counts->sum());

        return ($sort ? $counts->sortDesc() : $counts)
            ->map(fn (int $n, string $label) => [
                'label' => $label,
                'pilots' => $n,
                'percent' => (int) round($n / $total * 100),
            ])
            ->values()
            ->all();
    }
}
