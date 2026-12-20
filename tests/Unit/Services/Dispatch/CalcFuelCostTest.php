<?php

namespace Tests\Unit\Services\Dispatch;

use App\Models\Airport;
use App\Models\Enums\FuelType;
use App\Services\Dispatch\CalcFuelCost;
use Tests\TestCase;

class CalcFuelCostTest extends TestCase
{
    protected CalcFuelCost $calcFuelCost;

    /** Prices aren't fillable, so set them directly. */
    protected function airport(?float $avgas, ?float $jet = null): Airport
    {
        $airport = new Airport();
        $airport->avgas_price = $avgas;
        $airport->jetfuel_price = $jet;

        return $airport;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->calcFuelCost = app()->make(CalcFuelCost::class);
    }

    public function test_avgas_uses_the_avgas_price(): void
    {
        $airport = $this->airport(6.50, 4.00);
        $this->assertEquals(650.0, $this->calcFuelCost->execute($airport, FuelType::AVGAS, 100));
    }

    public function test_jet_fuel_uses_the_jet_fuel_price(): void
    {
        $airport = $this->airport(6.50, 4.00);
        $this->assertEquals(400.0, $this->calcFuelCost->execute($airport, FuelType::JET, 100));
    }

    public function test_draining_fuel_is_a_refund(): void
    {
        $airport = $this->airport(6.50);
        $this->assertEquals(-65.0, $this->calcFuelCost->execute($airport, FuelType::AVGAS, -10));
    }

    public function test_no_price_costs_nothing(): void
    {
        $airport = $this->airport(null);
        $this->assertEquals(0.0, $this->calcFuelCost->execute($airport, FuelType::AVGAS, 100));
    }
}
