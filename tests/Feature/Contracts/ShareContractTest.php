<?php

namespace Tests\Feature\Contracts;

use App\Models\Contract;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Ramsey\Uuid\Uuid;
use Tests\TestCase;

class ShareContractTest extends TestCase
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

    public function test_shares_the_pilots_own_contract(): void
    {
        $this->actingAs($this->user)
            ->post(route('contracts.share', $this->contract))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('contracts', [
            'id' => $this->contract->id,
            'user_id' => null,
            'is_shared' => true,
        ]);
    }

    public function test_a_shared_contract_leaves_the_pilots_trip(): void
    {
        $trip = Trip::factory()->create(['user_id' => $this->user->id]);
        $trip->contracts()->attach($this->contract);

        $this->actingAs($this->user)->post(route('contracts.share', $this->contract));

        $this->assertSame(0, $trip->contracts()->count());
    }

    public function test_requires_sign_in(): void
    {
        $this->post(route('contracts.share', $this->contract))->assertRedirectToRoute('login');

        $this->assertDatabaseHas('contracts', ['id' => $this->contract->id, 'user_id' => $this->user->id]);
    }

    public function test_cannot_share_another_pilots_contract(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('contracts.share', $this->contract))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('contracts', ['id' => $this->contract->id, 'user_id' => $this->user->id, 'is_shared' => false]);
    }

    public function test_cannot_share_an_untaken_contract(): void
    {
        $open = Contract::factory()->create(['user_id' => null]);

        $this->actingAs($this->user)
            ->post(route('contracts.share', $open))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('contracts', ['id' => $open->id, 'is_shared' => false]);
    }

    public function test_cannot_share_a_contract_in_progress(): void
    {
        $this->contract->forceFill(['active_pirep' => Uuid::uuid4()])->save();

        $this->actingAs($this->user)
            ->post(route('contracts.share', $this->contract))
            ->assertSessionHas('error', 'Contract is in progress');

        $this->assertDatabaseHas('contracts', ['id' => $this->contract->id, 'user_id' => $this->user->id]);
    }

    public function test_old_api_route_is_gone(): void
    {
        $this->postJson('/api/contracts/share', ['id' => $this->contract->id])->assertNotFound();
    }
}
