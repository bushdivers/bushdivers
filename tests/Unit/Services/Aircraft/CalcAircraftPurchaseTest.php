<?php

namespace Tests\Unit\Services\Aircraft;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Fleet;
use App\Services\Aircraft\CalcAircraftPurchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalcAircraftPurchaseTest extends TestCase
{
    use RefreshDatabase;

    protected Airport $hq;
    protected Fleet $fleet;
    protected CalcAircraftPurchase $calc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hq = Airport::factory()->create(['identifier' => 'AYMR', 'lat' => -6.36188, 'lon' => 143.23070]);
        $this->fleet = Fleet::factory()->create(['hq_airport_id' => $this->hq->id, 'new_price' => 395000]);
        $this->calc = $this->app->make(CalcAircraftPurchase::class);
    }

    public function test_new_at_hq_is_the_list_price(): void
    {
        $invoice = $this->calc->forNew($this->fleet, $this->hq);

        $this->assertSame(395000.0, $invoice['total']);
        $this->assertSame(['aircraft'], array_column($invoice['lines'], 'key'));
    }

    public function test_new_elsewhere_adds_ten_times_the_jumpseat_fare(): void
    {
        $other = Airport::factory()->create(['identifier' => 'AYPY', 'lat' => -9.44338, 'lon' => 147.22005]);
        $fare = round($this->hq->distanceTo($other) * 0.25, 2);

        $invoice = $this->calc->forNew($this->fleet, $other);

        $this->assertEqualsWithDelta(395000 + $fare * 10, $invoice['total'], 0.01);
        $this->assertSame(['aircraft', 'delivery'], array_column($invoice['lines'], 'key'));
    }

    public function test_used_is_the_asking_price(): void
    {
        $aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id]);
        $aircraft->sale_price = 74500;

        $this->assertSame(74500.0, $this->calc->forUsed($aircraft)['total']);
    }
}
