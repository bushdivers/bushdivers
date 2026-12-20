<?php

namespace Tests\Feature\MarketPlace;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Enums\TransactionTypes;
use App\Models\Fleet;
use App\Models\FleetVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Fleet $fleet;
    protected Airport $hq;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->hq = Airport::factory()->create([
            'identifier' => 'AYMR',
            'lat' => -6.36188,
            'lon' => 143.23070,
        ]);
        $this->fleet = Fleet::factory()->create([
            'hq_airport_id' => $this->hq->id,
            'can_purchase_new' => true,
            'new_price' => 10000,
        ]);
    }

    private function fund(float $amount): void
    {
        DB::table('user_accounts')->insert([
            'user_id' => $this->user->id,
            'type' => TransactionTypes::Bonus,
            'total' => $amount,
        ]);
    }

    private function newPurchase(array $overrides = []): array
    {
        return array_merge([
            'purchaseType' => 'new',
            'hub' => 'AYMR',
            'deliveryIcao' => 'AYMR',
            'reg' => 'N1234',
            'id' => $this->fleet->id,
        ], $overrides);
    }

    public function test_purchase_success(): void
    {
        $this->fund(10000000);

        $response = $this->actingAs($this->user)->post('/marketplace/purchase/user', $this->newPurchase());

        $response->assertStatus(302);
        $this->assertDatabaseHas('user_accounts', [
            'user_id' => $this->user->id,
            'type' => TransactionTypes::AircraftPurchase,
            'total' => -11250,
        ]);
        $this->assertDatabaseHas('aircraft', [
            'owner_id' => $this->user->id,
            'registration' => 'N1234',
            'fleet_id' => $this->fleet->id,
        ]);
    }

    public function test_price_posted_by_the_browser_is_ignored(): void
    {
        $this->fund(10000000);

        $this->actingAs($this->user)->post('/marketplace/purchase/user', $this->newPurchase(['total' => 1]));

        $this->assertDatabaseHas('user_accounts', [
            'user_id' => $this->user->id,
            'type' => TransactionTypes::AircraftPurchase,
            'total' => -11250,
        ]);
    }

    public function test_delivery_away_from_hq_is_charged(): void
    {
        $this->fund(10000000);
        $here = Airport::factory()->create(['identifier' => 'AYPY', 'lat' => -9.44338, 'lon' => 147.22005]);
        $this->user->update(['current_airport_id' => $here->id]);

        $this->actingAs($this->user)->post('/marketplace/purchase/user', $this->newPurchase(['deliveryIcao' => 'AYPY']));

        $charged = -DB::table('user_accounts')
            ->where('user_id', $this->user->id)
            ->where('type', TransactionTypes::AircraftPurchase)
            ->value('total');
        $this->assertGreaterThan(11250, $charged);
    }

    public function test_purchase_not_processed_with_insufficient_funds(): void
    {
        $this->fund(500);

        $response = $this->actingAs($this->user)->post('/marketplace/purchase/user', $this->newPurchase());

        $response->assertRedirectBack()->assertSessionHas('error', 'Insufficient funds');
        $this->assertDatabaseMissing('user_accounts', [
            'user_id' => $this->user->id,
            'type' => TransactionTypes::AircraftPurchase,
        ]);
    }

    public function test_cannot_buy_new_when_the_type_is_not_built(): void
    {
        $this->fund(10000000);
        $this->fleet->can_purchase_new = false;
        $this->fleet->save();

        $this->actingAs($this->user)->post('/marketplace/purchase/user', $this->newPurchase())
            ->assertSessionHas('error', 'This aircraft cannot be bought new');
    }

    public function test_used_purchase_charges_the_asking_price(): void
    {
        $this->fund(10000000);
        $aircraft = Aircraft::factory()->create([
            'fleet_id' => $this->fleet->id,
            'owner_id' => null,
            'current_airport_id' => $this->hq->id,
            'registration' => 'P2-ABC',
        ]);
        $aircraft->sale_price = 75000;
        $aircraft->save();

        $this->actingAs($this->user)->post('/marketplace/purchase/user', [
            'purchaseType' => 'used',
            'hub' => 'AYMR',
            'reg' => 'P2-ABC',
            'id' => $aircraft->id,
            'total' => 1,
        ]);

        $this->assertDatabaseHas('aircraft', ['id' => $aircraft->id, 'owner_id' => $this->user->id]);
        $this->assertDatabaseHas('user_accounts', [
            'user_id' => $this->user->id,
            'type' => TransactionTypes::AircraftPurchase,
            'total' => -76250,
        ]);
    }

    public function test_cannot_buy_an_aircraft_that_is_not_for_sale(): void
    {
        $this->fund(10000000);
        $owner = User::factory()->create();
        $aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'owner_id' => $owner->id]);

        $this->actingAs($this->user)->post('/marketplace/purchase/user', [
            'purchaseType' => 'used',
            'hub' => 'AYMR',
            'reg' => $aircraft->registration,
            'id' => $aircraft->id,
        ])->assertSessionHas('error', 'This aircraft is not for sale');

        $this->assertDatabaseHas('aircraft', ['id' => $aircraft->id, 'owner_id' => $owner->id]);
    }

    public function test_new_purchase_with_a_variant_adds_its_price(): void
    {
        $this->fund(10000000);
        $floats = FleetVariant::factory()->create(['fleet_id' => $this->fleet->id, 'is_default' => false, 'name' => 'Floats', 'extra_price' => 4800]);

        $this->actingAs($this->user)->post('/marketplace/purchase/user', $this->newPurchase(['variant' => $floats->id]));

        $this->assertDatabaseHas('user_accounts', ['user_id' => $this->user->id, 'type' => TransactionTypes::AircraftPurchase, 'total' => -16050]);
        $this->assertDatabaseHas('aircraft', ['registration' => 'N1234', 'fleet_variant_id' => $floats->id]);
    }

    public function test_cannot_buy_a_variant_without_a_price(): void
    {
        $this->fund(10000000);
        $other = FleetVariant::factory()->create(['fleet_id' => $this->fleet->id, 'is_default' => false, 'extra_price' => null]);

        $this->actingAs($this->user)->post('/marketplace/purchase/user', $this->newPurchase(['variant' => $other->id]))
            ->assertSessionHas('error', 'This version cannot be bought new');
    }

    public function test_used_purchase_with_a_new_registration_and_inspection(): void
    {
        $this->fund(10000000);
        $aircraft = Aircraft::factory()->create([
            'fleet_id' => $this->fleet->id,
            'owner_id' => null,
            'current_airport_id' => $this->hq->id,
            'registration' => 'P2-ABC',
            'last_inspected_at' => now()->subMonths(10),
        ]);
        $aircraft->sale_price = 75000;
        $aircraft->save();

        $this->actingAs($this->user)->post('/marketplace/purchase/user', [
            'purchaseType' => 'used',
            'hub' => 'AYMR',
            'reg' => 'p2-rus',
            'id' => $aircraft->id,
            'inspection' => true,
        ]);

        $aircraft->refresh();
        $this->assertSame('P2-RUS', $aircraft->registration);
        $this->assertTrue($aircraft->last_inspected_at->isToday());
        $this->assertDatabaseHas('user_accounts', [
            'user_id' => $this->user->id,
            'type' => TransactionTypes::AircraftPurchase,
            'total' => -77400,
        ]);
    }

    public function test_new_can_only_be_delivered_to_hq_or_the_buyers_airport(): void
    {
        $this->fund(10000000);
        Airport::factory()->create(['identifier' => 'AYPY']);

        $this->actingAs($this->user)->post('/marketplace/purchase/user', $this->newPurchase(['deliveryIcao' => 'AYPY']))
            ->assertSessionHas('error', 'It can be collected at the factory or delivered to your airport');
        $this->assertDatabaseMissing('aircraft', ['registration' => 'N1234']);
    }

    public function test_registration_in_use_is_refused(): void
    {
        $this->fund(10000000);
        Aircraft::factory()->create(['registration' => 'N1234']);

        $this->actingAs($this->user)->post('/marketplace/purchase/user', $this->newPurchase())
            ->assertSessionHasErrors('reg');
    }

    public function test_used_keeping_its_own_registration_is_allowed(): void
    {
        $this->fund(10000000);
        $aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'owner_id' => null, 'registration' => 'P2-ABC', 'sale_price' => 1000]);

        $this->actingAs($this->user)->post('/marketplace/purchase/user', [
            'purchaseType' => 'used', 'hub' => 'AYMR', 'reg' => 'P2-ABC', 'id' => $aircraft->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('aircraft', ['id' => $aircraft->id, 'owner_id' => $this->user->id]);
    }

    public function test_unknown_hub_is_refused(): void
    {
        $this->fund(10000000);

        $this->actingAs($this->user)->post('/marketplace/purchase/user', $this->newPurchase(['hub' => 'ZZZZ']))
            ->assertSessionHasErrors('hub');
    }
}
