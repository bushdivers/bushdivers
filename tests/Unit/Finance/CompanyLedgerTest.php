<?php

namespace Tests\Unit\Finance;

use App\Models\Enums\AirlineTransactionTypes;
use App\Models\Pirep;
use App\Services\Finance\CompanyLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CompanyLedgerTest extends TestCase
{
    use RefreshDatabase;

    protected CompanyLedger $ledger;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 12:00:00');
        $this->ledger = app(CompanyLedger::class);
    }

    protected function add(int $type, float $total, string $at, ?string $pirepId = null, ?string $memo = null): void
    {
        DB::table('account_ledgers')->insert([
            'transaction_type' => $type, 'total' => $total, 'memo' => $memo,
            'pirep_id' => $pirepId, 'created_at' => $at, 'updated_at' => $at,
        ]);
    }

    public function test_balance_and_change_this_month(): void
    {
        $this->add(AirlineTransactionTypes::ContractIncome, 1000, '2026-11-20 10:00:00');
        $this->add(AirlineTransactionTypes::ContractIncome, 400, '2026-12-02 10:00:00');
        $this->add(AirlineTransactionTypes::FuelFees, -150, '2026-12-03 10:00:00');

        $this->assertSame(1250.0, $this->ledger->balance());
        $this->assertSame(250.0, $this->ledger->changeThisMonth());
    }

    public function test_months_give_income_costs_and_closing_balance_oldest_first(): void
    {
        $this->add(AirlineTransactionTypes::GeneralIncome, 5000, '2026-08-31 23:00:00'); // before the window
        $this->add(AirlineTransactionTypes::ContractIncome, 600, '2026-10-05 10:00:00');
        $this->add(AirlineTransactionTypes::LandingFees, -100, '2026-10-06 10:00:00');
        $this->add(AirlineTransactionTypes::FuelFees, -50, '2026-12-01 00:00:00');

        $months = $this->ledger->months(4);

        $this->assertSame([
            ['month' => '2026-09', 'income' => 0.0, 'costs' => 0.0, 'balance' => 5000.0],
            ['month' => '2026-10', 'income' => 600.0, 'costs' => 100.0, 'balance' => 5500.0],
            ['month' => '2026-11', 'income' => 0.0, 'costs' => 0.0, 'balance' => 5500.0],
            ['month' => '2026-12', 'income' => 0.0, 'costs' => 50.0, 'balance' => 5450.0],
        ], $months);
    }

    public function test_costs_this_month_group_by_category_largest_first(): void
    {
        $this->add(AirlineTransactionTypes::LandingFees, -30, '2026-12-02 10:00:00');
        $this->add(AirlineTransactionTypes::GroundHandlingFees, -20, '2026-12-02 10:00:00');
        $this->add(AirlineTransactionTypes::FuelFees, -400, '2026-12-03 10:00:00');
        $this->add(AirlineTransactionTypes::ContractIncome, 900, '2026-12-03 10:00:00');
        $this->add(AirlineTransactionTypes::FuelFees, -999, '2026-11-30 10:00:00'); // last month

        $this->assertSame([
            ['category' => 'fuel', 'total' => 400.0],
            ['category' => 'fees', 'total' => 50.0],
        ], $this->ledger->costsThisMonth());
    }

    public function test_transactions_are_newest_first_with_running_balance_and_flight(): void
    {
        $pirep = Pirep::factory()->create();
        $this->add(AirlineTransactionTypes::ContractIncome, 300, '2026-12-01 10:00:00', $pirep->id, 'Contract Income');
        $this->add(AirlineTransactionTypes::HubRentalFees, -100, '2026-12-02 10:00:00', null, 'Monthly Hub Rental - AYPY');

        $rows = $this->ledger->describe($this->ledger->transactions()->get());

        $this->assertSame('Hub rent', $rows[0]['label']);
        $this->assertSame('Monthly Hub Rental - AYPY', $rows[0]['memo']);
        $this->assertSame('hubs', $rows[0]['category']);
        $this->assertSame(-100.0, $rows[0]['amount']);
        $this->assertSame(200.0, $rows[0]['balance']);
        $this->assertNull($rows[0]['flight']);
        $this->assertSame(300.0, $rows[1]['balance']);
        $this->assertSame($pirep->depAirport->identifier, $rows[1]['flight']['from']);
        $this->assertSame($pirep->aircraft->registration, $rows[1]['flight']['registration']);
    }
}
