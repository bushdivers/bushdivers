<?php

namespace Tests\Unit\Finance;

use App\Services\Finance\DescribeCompanyHealth;
use PHPUnit\Framework\TestCase;

class DescribeCompanyHealthTest extends TestCase
{
    /** Past months with these income/costs, then a running month that's ignored. */
    protected function months(array $pairs): array
    {
        $months = array_map(fn (array $p) => ['month' => 'x', 'income' => $p[0], 'costs' => $p[1], 'balance' => 0.0], $pairs);
        $months[] = ['month' => 'now', 'income' => 0.0, 'costs' => 99999.0, 'balance' => 0.0];

        return $months;
    }

    public function test_healthy_with_six_months_covered_and_last_month_in_profit(): void
    {
        $health = (new DescribeCompanyHealth())->execute(6000, $this->months([[200, 100], [300, 100]]));

        $this->assertSame(['status' => 'healthy', 'monthsCovered' => 60.0, 'lastMonthNet' => 200.0], $health);
    }

    public function test_watch_when_last_month_lost_money_even_with_plenty_of_cash(): void
    {
        $health = (new DescribeCompanyHealth())->execute(6000, $this->months([[200, 100], [50, 100]]));

        $this->assertSame('watch', $health['status']);
        $this->assertSame(-50.0, $health['lastMonthNet']);
    }

    public function test_watch_from_three_months_and_at_risk_below(): void
    {
        $months = $this->months([[0, 1000], [2000, 1000]]);

        $this->assertSame('watch', (new DescribeCompanyHealth())->execute(3000, $months)['status']);
        $this->assertSame('risk', (new DescribeCompanyHealth())->execute(2999, $months)['status']);
        $this->assertSame('risk', (new DescribeCompanyHealth())->execute(-500, $months)['status']);
    }

    public function test_months_without_costs_dont_lower_the_average(): void
    {
        $health = (new DescribeCompanyHealth())->execute(1000, $this->months([[0, 0], [0, 100], [500, 300]]));

        $this->assertSame(5.0, $health['monthsCovered']); // 1,000 ÷ 200
    }

    public function test_no_costs_yet_is_healthy_unless_overdrawn(): void
    {
        $this->assertSame(
            ['status' => 'healthy', 'monthsCovered' => null, 'lastMonthNet' => 0.0],
            (new DescribeCompanyHealth())->execute(100, $this->months([[0, 0]]))
        );
        $this->assertSame('risk', (new DescribeCompanyHealth())->execute(-1, [])['status']);
    }
}
