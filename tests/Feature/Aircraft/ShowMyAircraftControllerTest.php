<?php

namespace Tests\Feature\Aircraft;

use App\Models\Aircraft;
use App\Models\Fleet;
use App\Models\Pirep;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowMyAircraftControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_the_pilots_aircraft_and_rentals(): void
    {
        $user = User::factory()->create();
        $fleet = Fleet::factory()->create(['used_high_price' => 100000, 'tbo_mins' => 1000, 'rental_cost' => 310]);
        $mine = Aircraft::factory()->create(['owner_id' => $user->id, 'fleet_id' => $fleet->id, 'registration' => 'G-RUSS']);
        Aircraft::factory()->create(['owner_id' => User::factory()->create()->id]);
        $rental = Rental::factory()->create(['user_id' => $user->id, 'fleet_id' => $fleet->id]);
        Pirep::factory()->inProgress()->create(['user_id' => $user->id, 'aircraft_id' => $rental->id, 'is_rental' => true]);

        $this->actingAs($user)->get('/my-aircraft')->assertInertia(
            fn ($page) => $page
                ->component('Fleet/MyAircraft')
                ->has('owned', 1)
                ->where('owned.0.registration', 'G-RUSS')
                ->where('owned.0.flight', null)
                ->has('owned.0.health.engines')
                ->has('rentals', 1)
                ->where('rentals.0.rate', 310)
                ->where('rentals.0.flight', 'flying')
                ->has('rentals.0.returnCharges.lines')
                ->where('fleetValue', 100000)
                ->missing('earnedThisMonth')
                ->loadDeferredProps(fn ($reload) => $reload->where('earnedThisMonth', 0))
        );
    }
}
