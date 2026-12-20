<?php

namespace Tests\Unit\Finance;

use App\Models\Aircraft;
use App\Models\AirlineFees;
use App\Models\Airport;
use App\Models\Enums\AircraftStatus;
use App\Models\Fleet;
use App\Services\Finance\CalcCompanyFixedCosts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalcCompanyFixedCostsTest extends TestCase
{
    use RefreshDatabase;

    public function test_hub_rent_and_fees_for_each_active_fleet_aircraft_by_size(): void
    {
        foreach ([
            'Hub Rental' => 1000, 'Aircraft Parking - Small' => 10, 'Aircraft Parking - Large' => 50,
            'Aircraft Ownership - Small' => 100, 'Aircraft Ownership - Large' => 500,
        ] as $name => $amount) {
            AirlineFees::factory()->create(['fee_type' => 1, 'fee_name' => $name, 'fee_amount' => $amount]);
        }
        $hub = Airport::factory()->create(['is_hub' => true]);
        $small = Fleet::factory()->create(['size' => 'S']);
        $large = Fleet::factory()->create(['size' => 'L']);
        Aircraft::factory()->count(2)->atAirport($hub)->create(['fleet_id' => $small->id, 'owner_id' => 0]);
        Aircraft::factory()->atAirport($hub)->create(['fleet_id' => $large->id, 'owner_id' => 0]);
        Aircraft::factory()->atAirport($hub)->create(['fleet_id' => $large->id, 'owner_id' => 0, 'status' => AircraftStatus::SCRAPPED]);
        Aircraft::factory()->atAirport($hub)->create(['fleet_id' => $large->id, 'owner_id' => 99]); // privately owned

        $costs = app(CalcCompanyFixedCosts::class)->execute();

        $this->assertSame(Airport::where('is_hub', true)->count() * 1000.0, $costs['hubs']);
        $this->assertSame(70.0, $costs['parking']);     // 2 × 10 + 50
        $this->assertSame(700.0, $costs['ownership']);  // 2 × 100 + 500
        $this->assertSame($costs['hubs'] + 770.0, $costs['total']);
    }
}
