<?php

namespace App\Services\Finance;

use App\Models\Enums\PirepState;
use App\Models\Enums\TransactionCategories;
use App\Models\Pirep;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reads a pilot's transactions (user_accounts) for the finances page.
 * Amounts are shown as recorded, never recomputed.
 */
class PilotLedger
{
    public const FILTERS = ['all', 'income', 'costs', 'loan', 'flights'];

    /**
     * The pilot's transactions, newest first, each with the balance after
     * it. The balance runs over the whole ledger, whatever the filter.
     */
    public function transactions(int $userId, string $filter): Builder
    {
        $withBalance = DB::table('user_accounts')
            ->where('user_id', $userId)
            ->select('id', 'type', 'total', 'flight_id', 'created_at')
            ->selectRaw('SUM(total) OVER (ORDER BY created_at, id) as balance');

        return DB::query()
            ->fromSub($withBalance, 't')
            ->when($filter === 'income', fn (Builder $q) => $q->where('total', '>', 0))
            ->when($filter === 'costs', fn (Builder $q) => $q->where('total', '<', 0))
            ->when($filter === 'loan', fn (Builder $q) => $q->whereIn('type', TransactionCategories::typesIn(TransactionCategories::LOAN)))
            ->when($filter === 'flights', fn (Builder $q) => $q->whereNotNull('flight_id'))
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * Rows for the page: what each transaction was and, for one made by a
     * flight, the route and aircraft.
     *
     * @param  Collection<int, object>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    public function describe(Collection $rows): Collection
    {
        $flights = $this->flights($rows->pluck('flight_id')->filter()->unique()->values()->all());

        return $rows->map(function (object $row) use ($flights) {
            $amount = round((float) $row->total, 2);
            $flight = $row->flight_id ? $flights->get($row->flight_id) : null;

            return [
                'id' => (int) $row->id,
                'date' => Carbon::parse($row->created_at)->toIso8601String(),
                'label' => TransactionCategories::label((int) $row->type, $amount),
                'category' => TransactionCategories::of((int) $row->type),
                'amount' => $amount,
                'balance' => round((float) $row->balance, 2),
                'flight' => $flight,
            ];
        });
    }

    /**
     * Balance at the end of each of the last $days days, oldest first, today last.
     *
     * @return list<array{date: string, balance: float}>
     */
    public function dailyBalances(int $userId, int $days, ?CarbonInterface $now = null): array
    {
        $now ??= now();
        $start = $now->copy()->startOfDay()->subDays($days - 1);

        $balance = (float) DB::table('user_accounts')
            ->where('user_id', $userId)
            ->where('created_at', '<', $start)
            ->sum('total');

        $byDay = DB::table('user_accounts')
            ->where('user_id', $userId)
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, SUM(total) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $series = [];
        for ($day = $start->copy(); $day->lessThanOrEqualTo($now); $day->addDay()) {
            $balance += (float) ($byDay[$day->toDateString()] ?? 0);
            $series[] = ['date' => $day->toDateString(), 'balance' => round($balance, 2)];
        }

        return $series;
    }

    /** How much the balance changed over the last $days days. */
    public function changeOver(int $userId, int $days): float
    {
        return round((float) DB::table('user_accounts')
            ->where('user_id', $userId)
            ->where('created_at', '>=', now()->subDays($days))
            ->sum('total'), 2);
    }

    /**
     * This calendar month so far: money in and out, the total for each
     * category (largest first), and the aircraft whose flights earned most.
     *
     * @return array{in: float, out: float, net: float, categories: list<array{category: string, total: float}>, bestEarner: array{registration: string, total: float}|null}
     */
    public function month(int $userId, ?CarbonInterface $now = null): array
    {
        $now ??= now();
        $rows = DB::table('user_accounts')
            ->where('user_id', $userId)
            ->where('created_at', '>=', $now->copy()->startOfMonth())
            ->get(['type', 'total', 'flight_id']);

        $in = round((float) $rows->where('total', '>', 0)->sum('total'), 2);
        $out = round((float) $rows->where('total', '<', 0)->sum('total'), 2);

        $categories = $rows
            ->groupBy(fn (object $r) => TransactionCategories::of((int) $r->type))
            ->map(fn (Collection $group, string $category) => ['category' => $category, 'total' => round((float) $group->sum('total'), 2)])
            ->filter(fn (array $c) => $c['total'] != 0)
            ->sortByDesc(fn (array $c) => abs($c['total']))
            ->values()
            ->all();

        $flights = $this->flights($rows->pluck('flight_id')->filter()->unique()->values()->all());
        $registration = fn (object $r) => $r->flight_id ? ($flights->get($r->flight_id)['registration'] ?? null) : null;
        $best = $rows
            ->filter(fn (object $r) => $registration($r) !== null)
            ->groupBy($registration)
            ->map(fn (Collection $group, string $registration) => ['registration' => $registration, 'total' => round((float) $group->sum('total'), 2)])
            ->sortByDesc('total')
            ->first();

        return [
            'in' => $in,
            'out' => $out,
            'net' => round($in + $out, 2),
            'categories' => $categories,
            'bestEarner' => $best && $best['total'] > 0 ? $best : null,
        ];
    }

    /**
     * The flights behind transactions, by id: route, aircraft and whether
     * the flight has a logbook page yet.
     *
     * @param  list<string>  $ids
     * @return Collection<string, array{id: string, from: string|null, to: string|null, registration: string|null, inLogbook: bool}>
     */
    protected function flights(array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }

        return Pirep::with('depAirport:id,identifier', 'arrAirport:id,identifier', 'aircraft:id,registration', 'rental:id,registration')
            ->whereIn('id', $ids)
            ->get()
            ->mapWithKeys(fn (Pirep $p) => [$p->id => [
                'id' => $p->id,
                'from' => $p->depAirport?->identifier,
                'to' => $p->arrAirport?->identifier,
                'registration' => ($p->is_rental ? $p->rental : $p->aircraft)?->registration,
                'inLogbook' => in_array((int) $p->state, [PirepState::ACCEPTED, PirepState::REVIEW], true),
            ]]);
    }
}
