<?php

namespace App\Services\Finance;

/**
 * A one-word read on the company's money for the HQ finances banner. Display
 * only: it changes nothing.
 *
 * Healthy: cash covers 6 or more months of average costs and last month's
 * income beat its costs. Watch: 3 or more months. At risk: fewer than 3.
 */
class DescribeCompanyHealth
{
    public const HEALTHY_MONTHS = 6;
    public const WATCH_MONTHS = 3;

    /**
     * @param  list<array{month: string, income: float, costs: float, balance: float}>  $months  oldest first, this month last
     * @return array{status: 'healthy'|'watch'|'risk', monthsCovered: float|null, lastMonthNet: float|null}
     */
    public function execute(float $balance, array $months): array
    {
        // Whole months only: this month is still running.
        $past = array_slice($months, 0, -1);
        $withCosts = array_values(array_filter($past, fn (array $m) => $m['costs'] > 0));
        $last = $past === [] ? null : end($past);
        $lastNet = $last ? round($last['income'] - $last['costs'], 2) : null;

        if ($withCosts === []) {
            return [
                'status' => $balance < 0 ? 'risk' : 'healthy',
                'monthsCovered' => null,
                'lastMonthNet' => $lastNet,
            ];
        }

        $average = array_sum(array_column($withCosts, 'costs')) / count($withCosts);
        $covered = max(0, $balance) / $average;

        $status = match (true) {
            $covered >= self::HEALTHY_MONTHS && ($lastNet === null || $lastNet > 0) => 'healthy',
            $covered >= self::WATCH_MONTHS => 'watch',
            default => 'risk',
        };

        return ['status' => $status, 'monthsCovered' => round($covered, 1), 'lastMonthNet' => $lastNet];
    }
}
