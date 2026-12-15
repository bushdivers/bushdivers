<?php

namespace Tests\Unit\Services\Hq;

use App\Models\Aircraft;
use App\Models\AircraftEngine;
use App\Models\Airport;
use App\Models\Enums\AircraftState;
use App\Models\Enums\PirepState;
use App\Models\Fleet;
use App\Models\Pirep;
use App\Models\User;
use App\Services\Hq\ListCompanyFleet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListCompanyFleetTest extends TestCase
{
    use RefreshDatabase;

    protected Airport $hub;
    protected Fleet $fleet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hub = Airport::factory()->create(['identifier' => 'AYPY', 'is_hub' => true]);
        $this->fleet = Fleet::factory()->create(['tbo_mins' => 120000]);
    }

    protected function aircraft(string $registration, array $attributes = [], int $minsSince100hr = 0): Aircraft
    {
        $ac = Aircraft::factory()->atAirport($this->hub)->create([
            'registration' => $registration, 'fleet_id' => $this->fleet->id, 'owner_id' => 0,
            'wear' => 100, 'last_inspected_at' => now(), ...$attributes,
        ]);
        AircraftEngine::factory()->create(['aircraft_id' => $ac->id, 'wear' => $attributes['wear'] ?? 100, 'mins_since_100hr' => $minsSince100hr, 'mins_since_tbo' => 0]);

        return $ac;
    }

    protected function row(array $fleet, string $registration): array
    {
        return collect($fleet)->firstWhere('registration', $registration);
    }

    public function test_status_flight_next_check_and_who_can_fly(): void
    {
        $this->aircraft('P2-AVL', minsSince100hr: 3600);
        $flying = $this->aircraft('P2-FLY', ['state' => AircraftState::IN_USE]);
        $this->aircraft('P2-BKD', ['state' => AircraftState::BOOKED]);
        $this->aircraft('P2-MNT', minsSince100hr: 6000);
        $this->aircraft('P2-OWN', ['owner_id' => 42]);
        $this->aircraft('P2-FRY', ['is_ferry' => true]);
        $pilot = User::factory()->create();
        Pirep::factory()->create(['aircraft_id' => $flying->id, 'user_id' => $pilot->id, 'state' => PirepState::IN_PROGRESS]);

        $fleet = app(ListCompanyFleet::class)->execute($this->hub->id);

        $this->assertEqualsCanonicalizing(['P2-AVL', 'P2-FLY', 'P2-BKD', 'P2-MNT'], array_column($fleet, 'registration'));

        $available = $this->row($fleet, 'P2-AVL');
        $this->assertSame('available', $available['status']);
        $this->assertSame(2400, $available['nextCheckMins']);
        $this->assertTrue($available['canFly']);
        $this->assertTrue($available['atHub']);
        $this->assertSame('AYPY', $available['hub']);

        $this->assertSame('flying', $this->row($fleet, 'P2-FLY')['status']);
        $this->assertSame($pilot->pilot_id, $this->row($fleet, 'P2-FLY')['flight']['pilotId']);
        $this->assertFalse($this->row($fleet, 'P2-FLY')['canFly']);
        $this->assertSame('dispatched', $this->row($fleet, 'P2-BKD')['status']);

        $maintenance = $this->row($fleet, 'P2-MNT');
        $this->assertSame('maintenance', $maintenance['status']);
        $this->assertSame('100 h check due', $maintenance['maintenanceReason']);
        $this->assertFalse($maintenance['canFly']);
    }

    public function test_cant_fly_from_another_airport(): void
    {
        $this->aircraft('P2-AVL');
        $elsewhere = Airport::factory()->create();

        $fleet = app(ListCompanyFleet::class)->execute($elsewhere->id);

        $this->assertFalse($fleet[0]['canFly']);
    }

    public function test_low_condition_and_annual_reasons(): void
    {
        $this->aircraft('P2-WRN', ['wear' => 10]);
        $this->aircraft('P2-ANN', ['last_inspected_at' => now()->subYears(2)]);

        $fleet = app(ListCompanyFleet::class)->execute(null);

        $this->assertSame('Condition 10%', $this->row($fleet, 'P2-WRN')['maintenanceReason']);
        $this->assertSame('Annual inspection due', $this->row($fleet, 'P2-ANN')['maintenanceReason']);
    }
}
