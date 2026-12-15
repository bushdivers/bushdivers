<?php

namespace Tests\Unit\Services\Aircraft;

use App\Models\Aircraft;
use App\Models\Fleet;
use App\Services\Aircraft\CalcAircraftSalePrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalcAircraftSalePriceTest extends TestCase
{
    use RefreshDatabase;

    protected Fleet $fleet;
    protected CalcAircraftSalePrice $calc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fleet = Fleet::factory()->create([
            'tbo_mins' => 1000,
            'used_low_price' => 60000,
            'used_high_price' => 100000,
        ]);
        $this->calc = $this->app->make(CalcAircraftSalePrice::class);
    }

    public function test_high_price_before_tbo(): void
    {
        $aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'flight_time_mins' => 500]);

        $this->assertEquals(100000, $this->calc->execute($aircraft));
    }

    public function test_low_price_after_tbo(): void
    {
        $aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'flight_time_mins' => 1500]);

        $this->assertEquals(60000, $this->calc->execute($aircraft));
    }

    public function test_never_more_than_was_paid(): void
    {
        $aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'flight_time_mins' => 0]);
        $aircraft->sale_price = 80000;

        $this->assertEquals(78000, $this->calc->execute($aircraft));
    }

    public function test_paid_price_kept_when_too_small_to_discount(): void
    {
        $aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'flight_time_mins' => 0]);
        $aircraft->sale_price = 1500;

        $this->assertEquals(1500, $this->calc->execute($aircraft));
    }
}
