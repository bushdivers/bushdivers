<?php

namespace Tests\Feature\MarketPlace;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Fleet;
use App\Models\FleetVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowPurchaseTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Airport $hq;
    protected Airport $here;
    protected Fleet $fleet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hq = Airport::factory()->create(['identifier' => 'AYMR', 'lat' => -6.36188, 'lon' => 143.23070]);
        $this->here = Airport::factory()->create(['identifier' => 'AYPY', 'lat' => -9.44338, 'lon' => 147.22005]);
        $this->user = User::factory()->create(['current_airport_id' => $this->here->id]);
        $this->fleet = Fleet::factory()->create(['hq_airport_id' => $this->hq->id, 'can_purchase_new' => true, 'new_price' => 395000]);
    }

    public function test_new_offers_delivery_here_or_collection_at_hq_for_the_variant(): void
    {
        $floats = FleetVariant::factory()->create(['fleet_id' => $this->fleet->id, 'is_default' => false, 'name' => 'Floats', 'extra_price' => 48000]);

        $this->actingAs($this->user)->get("/marketplace/purchase/new/{$this->fleet->id}/user?variant={$floats->id}")->assertInertia(
            fn ($page) => $page
                ->component('Marketplace/Purchase')
                ->where('purchaseType', 'new')
                ->where('variant.name', 'Floats')
                ->has('delivery', 2)
                ->where('delivery.0.icao', 'AYPY')
                ->where('delivery.1.isHq', true)
                ->where('delivery.1.invoice.total', 395000 + 48000 + 1250)
                ->where('hubs', null)
        );
    }

    public function test_new_ignores_a_variant_that_cannot_be_bought(): void
    {
        $other = FleetVariant::factory()->create(['fleet_id' => $this->fleet->id, 'is_default' => false, 'extra_price' => null]);

        $this->actingAs($this->user)->get("/marketplace/purchase/new/{$this->fleet->id}/user?variant={$other->id}")
            ->assertInertia(fn ($page) => $page->where('variant.isDefault', true));
    }

    public function test_used_sends_the_invoice_and_optional_fees(): void
    {
        $aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'owner_id' => null, 'sale_price' => 74500]);

        $this->actingAs($this->user)->get("/marketplace/purchase/used/{$aircraft->id}/user")->assertInertia(
            fn ($page) => $page
                ->where('purchaseType', 'used')
                ->where('aircraft.registration', $aircraft->registration)
                ->where('invoice.total', 75750)
                ->where('fees.inspection', 900)
                ->where('fees.reRegistration', 250)
        );
    }

    public function test_used_that_is_not_for_sale_is_not_found(): void
    {
        $aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'owner_id' => $this->user->id]);

        $this->actingAs($this->user)->get("/marketplace/purchase/used/{$aircraft->id}/user")->assertNotFound();
    }
}
