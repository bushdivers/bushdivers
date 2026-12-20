<?php

namespace Tests\Feature\MarketPlace;

use App\Models\Aircraft;
use App\Models\AircraftEngine;
use App\Models\Airport;
use App\Models\Fleet;
use App\Models\FleetVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowUsedAircraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_buy_new_options_and_nearby_used_aircraft(): void
    {
        $here = Airport::factory()->create(['lat' => -5.83, 'lon' => 144.29]);
        $seller = User::factory()->create(['name' => 'Sam Seller']);
        $user = User::factory()->create(['current_airport_id' => $here->id]);
        $fleet = Fleet::factory()->create(['hq_airport_id' => $here->id, 'can_purchase_new' => true, 'new_price' => 395000]);
        FleetVariant::factory()->create(['fleet_id' => $fleet->id, 'is_default' => false, 'name' => 'Floats', 'extra_price' => 48000]);
        FleetVariant::factory()->create(['fleet_id' => $fleet->id, 'is_default' => false, 'name' => 'Not sold', 'extra_price' => null]);

        $forSale = Aircraft::factory()->create([
            'fleet_id' => $fleet->id, 'current_airport_id' => $here->id, 'owner_id' => null,
            'sale_price' => 74500, 'previous_owner_id' => $seller->id,
        ]);
        AircraftEngine::factory()->create(['aircraft_id' => $forSale->id]);
        Aircraft::factory()->create(['fleet_id' => $fleet->id, 'current_airport_id' => $here->id, 'owner_id' => $seller->id]);

        $this->actingAs($user)->get("/marketplace/list/used/{$fleet->id}/user")->assertInertia(
            fn ($page) => $page
                ->component('Marketplace/UsedAircraft')
                ->where('buyNew.price', 395000)
                ->where('buyNew.delivery', 0)
                ->has('buyNew.variants', 2)
                ->where('buyNew.variants.1.name', 'Floats')
                ->has('used', 1)
                ->where('used.0.registration', $forSale->registration)
                ->where('used.0.previousOwner', 'Sam S')
                ->where('used.0.price', 74500)
                ->has('used.0.health.engines', 1)
        );
    }

    public function test_types_not_built_new_have_no_buy_new(): void
    {
        $here = Airport::factory()->create();
        $user = User::factory()->create(['current_airport_id' => $here->id]);
        $fleet = Fleet::factory()->create(['can_purchase_new' => false]);

        $this->actingAs($user)->get("/marketplace/list/used/{$fleet->id}/user")
            ->assertInertia(fn ($page) => $page->where('buyNew', null)->has('used', 0));
    }

    public function test_opening_the_page_does_not_generate_aircraft(): void
    {
        $here = Airport::factory()->create(['size' => 4]);
        $user = User::factory()->create(['current_airport_id' => $here->id]);
        $fleet = Fleet::factory()->create(['popularity' => 3, 'size' => 'S', 'used_low_price' => 50000]);

        $this->actingAs($user)->get("/marketplace/list/used/{$fleet->id}/user")->assertOk();

        $this->assertDatabaseCount('aircraft', 0);
    }
}
