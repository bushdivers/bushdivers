<?php

namespace Tests\Feature\Migrations;

use App\Models\Enums\AirlineTransactionTypes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CorrectFleetFuelLedgerSignsTest extends TestCase
{
    use RefreshDatabase;

    protected function add(int $type, float $total, string $memo): int
    {
        return DB::table('account_ledgers')->insertGetId([
            'transaction_type' => $type, 'total' => $total, 'memo' => $memo,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function total(int $id): float
    {
        return (float) DB::table('account_ledgers')->where('id', $id)->value('total');
    }

    public function test_flips_dispatch_fuel_whose_sign_disagrees_with_the_memo(): void
    {
        $fuel = AirlineTransactionTypes::FuelFees;
        $uplift = $this->add($fuel, 100, 'Fuel 25 at AYMH');           // booked as income
        $removal = $this->add($fuel, -40, 'Fuel -10 at AYMR');         // booked as a cost
        $correctUplift = $this->add($fuel, -60, 'Fuel 15 at AYPY');    // written by the fixed code
        $correctRemoval = $this->add($fuel, 20, 'Fuel -5 at AYPY');
        $oldStyle = $this->add($fuel, 13.34, 'Fuel Cost');             // pre-2024 calculation
        $otherType = $this->add(AirlineTransactionTypes::LandingFees, 50, 'Fuel 1 at AYPY');

        $migration = require database_path('migrations/2026_12_15_190000_correct_fleet_fuel_ledger_signs.php');
        $migration->up();
        $migration->up(); // again: nothing more changes

        $this->assertSame(-100.0, $this->total($uplift));
        $this->assertSame(40.0, $this->total($removal));
        $this->assertSame(-60.0, $this->total($correctUplift));
        $this->assertSame(20.0, $this->total($correctRemoval));
        $this->assertSame(13.34, $this->total($oldStyle));
        $this->assertSame(50.0, $this->total($otherType));
    }
}
