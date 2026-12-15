<?php

namespace App\Services\Finance;

use App\Models\Enums\CompanyTransactionCategories;
use App\Models\Pirep;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reads the company's transactions (account_ledgers) for Bush Divers HQ.
 * Amounts are shown as recorded, never recomputed: a positive total is
 * income and a negative one a cost.
 */
class CompanyLedger
{
    public function balance(): float
    {
        return round((float) DB::table('account_ledgers')->sum('total'), 2);
    }

    /** The net of everything recorded since the start of this month. */
    public function changeThisMonth(?CarbonInterface $now = null): float
    {
        $now ??= now();

        return round((float) DB::table('account_ledgers')
            ->where('created_at', '>=', $now->copy()->startOfMonth())
            ->sum('total'), 2);
    }

    /** Every transaction, newest first, each with the balance after it. */
    public function transactions(): Builder
    {
        $withBalance = DB::table('account_ledgers')
            ->select('id', 'transaction_type', 'total', 'memo', 'pirep_id', 'created_at')
            ->selectRaw('SUM(total) OVER (ORDER BY created_at, id) as balance');

        return DB::query()
            ->fromSub($withBalance, 't')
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
        $flights = $this->flights($rows->pluck('pirep_id')->filter()->unique()->values()->all());

        return $rows->map(fn (object $row) => [
            'id' => (int) $row->id,
            'date' => Carbon::parse($row->created_at)->toIso8601String(),
            'label' => CompanyTransactionCategories::label((int) $row->transaction_type),
            'memo' => $row->memo,
            'category' => CompanyTransactionCategories::of((int) $row->transaction_type),
            'amount' => round((float) $row->total, 2),
            'balance' => round((float) $row->balance, 2),
            'flight' => $row->pirep_id ? $flights->get($row->pirep_id) : null,
        ]);
    }

    /**
     * The last $count calendar months, oldest first and this month last:
     * money in, money out (as a positive figure) and the closing balance.
     *
     * @return list<array{month: string, income: float, costs: float, balance: float}>
     */
    public function months(int $count, ?CarbonInterface $now = null): array
    {
        $now ??= now();
        $start = $now->copy()->startOfMonth()->subMonthsNoOverflow($count - 1);

        $balance = (float) DB::table('account_ledgers')->where('created_at', '<', $start)->sum('total');

        $byMonth = DB::table('account_ledgers')
            ->where('created_at', '>=', $start)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as month")
            ->selectRaw('SUM(CASE WHEN total > 0 THEN total ELSE 0 END) as income')
            ->selectRaw('SUM(CASE WHEN total < 0 THEN -total ELSE 0 END) as costs')
            ->groupBy('month')
            ->get()
            ->keyBy('month');

        $series = [];
        for ($month = $start->copy(); $month->lessThanOrEqualTo($now); $month->addMonthNoOverflow()) {
            $row = $byMonth->get($month->format('Y-m'));
            $income = round((float) ($row->income ?? 0), 2);
            $costs = round((float) ($row->costs ?? 0), 2);
            $balance += $income - $costs;
            $series[] = [
                'month' => $month->format('Y-m'),
                'income' => $income,
                'costs' => $costs,
                'balance' => round($balance, 2),
            ];
        }

        return $series;
    }

    /**
     * Where the money went this month: the costs in each category, largest
     * first, as positive figures.
     *
     * @return list<array{category: string, total: float}>
     */
    public function costsThisMonth(?CarbonInterface $now = null): array
    {
        $now ??= now();

        return DB::table('account_ledgers')
            ->where('created_at', '>=', $now->copy()->startOfMonth())
            ->where('total', '<', 0)
            ->selectRaw('transaction_type, SUM(-total) as total')
            ->groupBy('transaction_type')
            ->get()
            ->groupBy(fn (object $r) => CompanyTransactionCategories::of((int) $r->transaction_type))
            ->map(fn (Collection $group, string $category) => ['category' => $category, 'total' => round((float) $group->sum('total'), 2)])
            ->sortByDesc('total')
            ->values()
            ->all();
    }

    /**
     * The flights behind transactions, by id: route and aircraft.
     *
     * @param  list<string>  $ids
     * @return Collection<string, array{from: string|null, to: string|null, registration: string|null}>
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
                'from' => $p->depAirport?->identifier,
                'to' => $p->arrAirport?->identifier,
                'registration' => ($p->is_rental ? $p->rental : $p->aircraft)?->registration,
            ]]);
    }
}
