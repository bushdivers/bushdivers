<?php

namespace Tests\Feature\Crew;

use App\Models\Aircraft;
use App\Models\Enums\FinancialConsts;
use App\Models\Enums\TripStatus;
use App\Models\Fleet;
use App\Models\Pirep;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ResetCareerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Aircraft $owned;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['loan' => 500]);
        $fleet = Fleet::factory()->create(['used_high_price' => 90000, 'used_low_price' => 60000, 'tbo_mins' => 1000]);
        $this->owned = Aircraft::factory()->create([
            'fleet_id' => $fleet->id,
            'owner_id' => $this->user->id,
            'flight_time_mins' => 10,
            'sale_price' => null,
        ]);
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        $this->post(route('profile.reset'))->assertRedirect(route('login.index'));
    }

    public function test_resets_the_career(): void
    {
        $this->actingAs($this->user)
            ->post(route('profile.reset'))
            ->assertSessionHas('success');

        $this->assertEquals(0, $this->user->fresh()->loan);
        $this->assertNull($this->owned->fresh()->owner_id);
        $this->assertEquals(90000, $this->owned->fresh()->sale_price);
        $this->assertEquals(FinancialConsts::WelcomeBonus, $this->user->fresh()->balance);
    }

    public function test_refused_while_a_flight_is_open(): void
    {
        Pirep::factory()->inProgress()->create(['user_id' => $this->user->id, 'aircraft_id' => $this->owned->id]);
        DB::table('user_accounts')->insert(['user_id' => $this->user->id, 'type' => 1, 'total' => 1234]);

        $this->actingAs($this->user)
            ->post(route('profile.reset'))
            ->assertSessionHas('error', 'Finish or cancel your flight before resetting your career');

        $this->assertEquals($this->user->id, $this->owned->fresh()->owner_id);
        $this->assertEquals(1234, $this->user->fresh()->balance);
    }

    public function test_drops_unfinished_trips_in_its_own_aircraft_only(): void
    {
        $fleetAircraft = Aircraft::factory()->create(['owner_id' => null]);
        $ownedTrip = Trip::factory()->create(['user_id' => $this->user->id, 'aircraft_id' => $this->owned->id, 'status' => TripStatus::PLANNED]);
        $fleetTrip = Trip::factory()->create(['user_id' => $this->user->id, 'aircraft_id' => $fleetAircraft->id, 'status' => TripStatus::PLANNED]);
        $flownTrip = Trip::factory()->create(['user_id' => $this->user->id, 'aircraft_id' => $this->owned->id, 'status' => TripStatus::COMPLETED]);

        $this->actingAs($this->user)->post(route('profile.reset'))->assertSessionHas('success');

        $this->assertModelMissing($ownedTrip);
        $this->assertModelExists($fleetTrip);
        $this->assertModelExists($flownTrip);
    }
}
