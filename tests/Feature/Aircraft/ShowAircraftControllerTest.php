<?php

namespace Tests\Feature\Aircraft;

use App\Models\Aircraft;
use App\Models\AircraftEngine;
use App\Models\Airport;
use App\Models\Fleet;
use App\Models\Pirep;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowAircraftControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Aircraft $aircraft;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $fleet = Fleet::factory()->create(['used_high_price' => 100000, 'tbo_mins' => 1000]);
        $airport = Airport::factory()->create(['identifier' => 'EGBJ', 'is_hub' => true]);
        $this->aircraft = Aircraft::factory()->create([
            'fleet_id' => $fleet->id,
            'owner_id' => $this->user->id,
            'registration' => 'G-RUSS',
            'current_airport_id' => $airport->id,
        ]);
        AircraftEngine::factory()->create(['aircraft_id' => $this->aircraft->id, 'engine_no' => 1]);
    }

    public function test_owner_sees_upkeep_and_can_manage(): void
    {
        Pirep::factory()->complete()->create(['user_id' => $this->user->id, 'aircraft_id' => $this->aircraft->id, 'distance' => 452]);

        $this->actingAs($this->user)->get("/aircraft/{$this->aircraft->id}")->assertInertia(
            fn ($page) => $page
                ->component('Fleet/Aircraft')
                ->where('aircraft.registration', 'G-RUSS')
                ->where('aircraft.source', 'owned')
                ->where('aircraft.location.icao', 'EGBJ')
                ->where('aircraft.location.identifier', 'EGBJ')
                ->has('aircraft.location.longest_runway_length')
                ->where('stats.flights', 1)
                ->where('stats.distance', 452)
                ->has('recentFlights', 1)
                ->where('can.manage', true)
                ->where('can.sell', true)
                ->where('can.relocate', false)
                ->where('maintenance.available', true)
                ->has('maintenance.engines', 1)
                ->where('salePrice', 100000)
        );
    }

    public function test_other_pilots_see_it_read_only(): void
    {
        $this->actingAs(User::factory()->create())->get("/aircraft/{$this->aircraft->id}")->assertInertia(
            fn ($page) => $page
                ->where('aircraft.source', 'private')
                ->where('can.manage', false)
                ->where('can.sell', false)
                ->where('maintenance', null)
                ->where('salePrice', null)
                ->where('stats.earned', null)
        );
    }

    public function test_fleet_manager_manages_and_relocates_fleet_aircraft(): void
    {
        $manager = User::factory()->create();
        $manager->roles()->attach(Role::where('role', 'fleet_manager')->first() ?? Role::factory()->create(['role' => 'fleet_manager']));
        $this->aircraft->owner_id = 0;
        $this->aircraft->save();

        $this->actingAs($manager)->get("/aircraft/{$this->aircraft->id}")->assertInertia(
            fn ($page) => $page
                ->where('aircraft.source', 'fleet')
                ->where('can.manage', true)
                ->where('can.relocate', true)
                ->where('can.sell', false)
        );
    }
}
