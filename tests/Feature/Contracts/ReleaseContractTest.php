<?php

namespace Tests\Feature\Contracts;

use App\Models\Airport;
use App\Models\Contract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Ramsey\Uuid\Uuid;
use Tests\TestCase;

class ReleaseContractTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Contract $contract;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->contract = Contract::factory()->create([
            'user_id' => $this->user->id,
            'is_available' => false,
        ]);
    }

    public function test_gives_back_the_pilots_own_contract(): void
    {
        $this->actingAs($this->user)
            ->post(route('contracts.release', $this->contract))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('contracts', [
            'id' => $this->contract->id,
            'user_id' => null,
            'is_available' => true,
        ]);
    }

    public function test_requires_sign_in(): void
    {
        $this->post(route('contracts.release', $this->contract))->assertRedirectToRoute('login');

        $this->assertDatabaseHas('contracts', ['id' => $this->contract->id, 'user_id' => $this->user->id]);
    }

    public function test_cannot_release_another_pilots_contract(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('contracts.release', $this->contract))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('contracts', ['id' => $this->contract->id, 'user_id' => $this->user->id, 'is_available' => false]);
    }

    public function test_cannot_release_a_contract_in_progress(): void
    {
        $this->contract->forceFill(['active_pirep' => Uuid::uuid4()])->save();

        $this->actingAs($this->user)
            ->post(route('contracts.release', $this->contract))
            ->assertSessionHas('error', 'Contract is in progress');

        $this->assertDatabaseHas('contracts', ['id' => $this->contract->id, 'user_id' => $this->user->id]);
    }

    public function test_cancels_a_fuel_contract_and_puts_the_fuel_back_on_sale(): void
    {
        $airport = Airport::factory()->create(['avgas_qty' => 10, 'is_hub' => false]);
        $fuel = Contract::factory()->create([
            'dep_airport_id' => $airport->id,
            'user_id' => $this->user->id,
            'is_fuel' => true,
            'fuel_qty' => 100,
            'fuel_type' => 1,
        ]);

        $this->actingAs($this->user)
            ->post(route('contracts.release', $fuel))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('contracts', ['id' => $fuel->id]);
        $this->assertEquals(110, $airport->refresh()->avgas_qty);
    }

    public function test_deletes_a_custom_route_instead_of_giving_it_to_others(): void
    {
        $this->contract->forceFill(['is_custom' => true])->save();

        $this->actingAs($this->user)
            ->post(route('contracts.release', $this->contract))
            ->assertSessionHas('success');

        $this->assertModelMissing($this->contract);
    }

    public function test_old_api_routes_are_gone(): void
    {
        $body = ['id' => $this->contract->id, 'userId' => $this->user->id, 'action' => 'remove'];
        $this->postJson('/api/contracts/bid', $body)->assertNotFound();
        $this->postJson('/api/contracts/assign', $body)->assertNotFound();
    }
}
