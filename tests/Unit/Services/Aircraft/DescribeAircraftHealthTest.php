<?php

namespace Tests\Unit\Services\Aircraft;

use App\Models\Aircraft;
use App\Models\AircraftEngine;
use App\Models\Fleet;
use App\Services\Aircraft\DescribeAircraftHealth;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DescribeAircraftHealthTest extends TestCase
{
    use RefreshDatabase;

    protected DescribeAircraftHealth $describe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->describe = $this->app->make(DescribeAircraftHealth::class);
    }

    private function aircraft(array $attrs = [], array $engine = []): Aircraft
    {
        $fleet = Fleet::factory()->create(['tbo_mins' => 108000]);
        $aircraft = Aircraft::factory()->create(array_merge(['fleet_id' => $fleet->id, 'wear' => 100], $attrs));
        AircraftEngine::factory()->create(array_merge([
            'aircraft_id' => $aircraft->id,
            'engine_no' => 1,
            'wear' => 100,
            'mins_since_100hr' => 600,
            'mins_since_tbo' => 600,
        ], $engine));

        return $aircraft->fresh();
    }

    public function test_healthy_aircraft(): void
    {
        $aircraft = $this->aircraft(['last_inspected_at' => Carbon::parse('2026-08-13')]);

        $health = $this->describe->execute($aircraft, Carbon::parse('2026-12-15'));

        $this->assertFalse($health['needsMaintenance']);
        $this->assertEquals(100, $health['condition']);
        $this->assertFalse($health['annual']['overdue']);
        $this->assertStringStartsWith('2027-08-13', $health['annual']['dueAt']);
        $this->assertSame(600, $health['engines'][0]['minsSince100hr']);
        $this->assertSame(108000, $health['engines'][0]['tboMins']);
    }

    public function test_annual_overdue(): void
    {
        $aircraft = $this->aircraft(['last_inspected_at' => Carbon::now()->subYears(2)]);

        $health = $this->describe->execute($aircraft);

        $this->assertTrue($health['annual']['overdue']);
        $this->assertTrue($health['needsMaintenance']);
    }

    public function test_100_hour_check_due(): void
    {
        $aircraft = $this->aircraft(['last_inspected_at' => Carbon::now()], ['mins_since_100hr' => 6000]);

        $this->assertTrue($this->describe->execute($aircraft)['needsMaintenance']);
    }

    public function test_low_condition_needs_maintenance(): void
    {
        $aircraft = $this->aircraft(['last_inspected_at' => Carbon::now(), 'wear' => 20], ['wear' => 20]);

        $this->assertTrue($this->describe->execute($aircraft)['needsMaintenance']);
    }
}
