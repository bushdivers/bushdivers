<?php

namespace Tests\Unit\Services\Aircraft;

use App\Models\Aircraft;
use App\Models\Enums\PirepState;
use App\Models\Fleet;
use App\Models\Pirep;
use App\Models\Rental;
use App\Services\Aircraft\UpdateFleetFuelBurn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateFleetFuelBurnTest extends TestCase
{
    use RefreshDatabase;

    protected Fleet $fleet;

    protected Aircraft $aircraft;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fleet = Fleet::factory()->create(['fuel_consumption' => null]);
        $this->aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id]);
    }

    /** Accepted flights of an hour each, burning these gallons. */
    private function fly(array $gallons, array $attributes = []): void
    {
        foreach ($gallons as $used) {
            Pirep::factory()->create([
                'aircraft_id' => $this->aircraft->id,
                'state' => PirepState::ACCEPTED,
                'flight_time' => 60,
                'fuel_used' => $used,
                ...$attributes,
            ]);
        }
    }

    public function test_sets_the_median_burn_per_hour(): void
    {
        // One wild report doesn't move the median.
        $this->fly([8, 8, 8, 8, 8, 9, 9, 9, 9, 9, 400]);

        $this->assertSame(1, app(UpdateFleetFuelBurn::class)->execute());
        $this->assertEquals(9.0, $this->fleet->fresh()->fuel_consumption);
    }

    public function test_works_out_gallons_per_hour_from_the_flight_time(): void
    {
        $this->fly(array_fill(0, 10, 5), ['flight_time' => 30]);

        app(UpdateFleetFuelBurn::class)->execute();

        $this->assertEquals(10.0, $this->fleet->fresh()->fuel_consumption);
    }

    public function test_leaves_types_with_too_few_flights_alone(): void
    {
        $this->fleet->forceFill(['fuel_consumption' => 12])->save();
        $this->fly(array_fill(0, UpdateFleetFuelBurn::MIN_FLIGHTS - 1, 30));

        $this->assertSame(0, app(UpdateFleetFuelBurn::class)->execute());
        $this->assertEquals(12, $this->fleet->fresh()->fuel_consumption);
    }

    public function test_ignores_short_unaccepted_and_fuelless_flights(): void
    {
        $this->fly(array_fill(0, 10, 8));
        $this->fly(array_fill(0, 20, 99), ['flight_time' => UpdateFleetFuelBurn::MIN_MINUTES - 1]);
        $this->fly(array_fill(0, 20, 99), ['state' => PirepState::REJECTED]);
        $this->fly(array_fill(0, 20, 0));

        app(UpdateFleetFuelBurn::class)->execute();

        $this->assertEquals(8.0, $this->fleet->fresh()->fuel_consumption);
    }

    public function test_counts_rental_flights_towards_their_type(): void
    {
        $rental = Rental::factory()->create(['fleet_id' => $this->fleet->id]);
        $this->fly(array_fill(0, 10, 20), ['aircraft_id' => $rental->id, 'is_rental' => true]);

        app(UpdateFleetFuelBurn::class)->execute();

        $this->assertEquals(20.0, $this->fleet->fresh()->fuel_consumption);
    }
}
