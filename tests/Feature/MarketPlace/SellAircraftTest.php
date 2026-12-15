<?php

namespace Tests\Feature\MarketPlace;

use App\Models\Aircraft;
use App\Models\Enums\TransactionTypes;
use App\Models\Fleet;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellAircraftTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Fleet $fleet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->fleet = Fleet::factory()->create(['used_high_price' => 100000, 'tbo_mins' => 1000]);
    }

    public function test_owner_sells_for_the_quoted_price(): void
    {
        $aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'owner_id' => $this->user->id]);

        $this->actingAs($this->user)->post("/marketplace/sell/{$aircraft->id}/user")
            ->assertSessionHas('success', 'Aircraft sold');

        $this->assertDatabaseHas('aircraft', ['id' => $aircraft->id, 'owner_id' => null, 'previous_owner_id' => $this->user->id, 'sale_price' => 100000]);
        $this->assertDatabaseHas('user_accounts', [
            'user_id' => $this->user->id,
            'type' => TransactionTypes::AircraftSale,
            'total' => 100000,
        ]);
    }

    public function test_cannot_sell_someone_elses_aircraft(): void
    {
        $owner = User::factory()->create();
        $aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'owner_id' => $owner->id]);

        $this->actingAs($this->user)->post("/marketplace/sell/{$aircraft->id}/user")
            ->assertSessionHas('error', 'You do not own this aircraft');

        $this->assertDatabaseHas('aircraft', ['id' => $aircraft->id, 'owner_id' => $owner->id]);
        $this->assertDatabaseMissing('user_accounts', ['user_id' => $this->user->id]);
    }

    public function test_pilot_cannot_sell_a_fleet_aircraft(): void
    {
        $aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'owner_id' => 0]);

        $this->actingAs($this->user)->post("/marketplace/sell/{$aircraft->id}/admin")
            ->assertSessionHas('error', 'You do not own this aircraft');

        $this->assertDatabaseHas('aircraft', ['id' => $aircraft->id, 'owner_id' => 0]);
    }

    public function test_fleet_admin_sells_a_fleet_aircraft(): void
    {
        $role = Role::where('role', 'fleet_admin')->first() ?? Role::factory()->create(['role' => 'fleet_admin']);
        $this->user->roles()->attach($role);
        $aircraft = Aircraft::factory()->create(['fleet_id' => $this->fleet->id, 'owner_id' => 0]);

        $this->actingAs($this->user)->post("/marketplace/sell/{$aircraft->id}/admin")
            ->assertSessionHas('success', 'Aircraft sold');

        $this->assertDatabaseHas('aircraft', ['id' => $aircraft->id, 'owner_id' => null, 'previous_owner_id' => 0]);
    }
}
