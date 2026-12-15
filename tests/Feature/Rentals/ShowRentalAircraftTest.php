<?php

namespace Tests\Feature\Rentals;

use App\Models\Airport;
use App\Models\Contract;
use App\Models\Fleet;
use App\Models\FleetVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowRentalAircraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_rental_types_with_terms_and_fits(): void
    {
        $here = Airport::factory()->create(['size' => 4, 'is_hub' => false, 'has_avgas' => true, 'has_jetfuel' => true]);
        $user = User::factory()->create(['current_airport_id' => $here->id]);
        $fleet = Fleet::factory()->create(['is_rental' => true, 'rental_cost' => 360]);
        FleetVariant::factory()->create(['fleet_id' => $fleet->id, 'cargo_capacity' => 800]);
        Fleet::factory()->create(['is_rental' => false]);
        Contract::factory()->create(['dep_airport_id' => $here->id, 'payload' => 500, 'cargo_qty' => 500]);

        $this->actingAs($user)->get('/rentals')->assertInertia(
            fn ($page) => $page
                ->component('Rentals/RentalList')
                ->where('airport.icao', $here->identifier)
                ->has('aircraft', 1)
                ->where('aircraft.0.rate', 360)
                ->where('aircraft.0.canRent', true)
                ->where('terms.minimumHours', 2)
                ->has('contractsHere')
                ->has('aircraft.0.fits')
        );
    }
}
