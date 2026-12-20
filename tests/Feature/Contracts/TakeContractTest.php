<?php

namespace Tests\Feature\Contracts;

use App\Models\Airport;
use App\Models\Contract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TakeContractTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Contract $contract;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $dep = Airport::factory()->create(['identifier' => 'AYMR']);
        $hub = Airport::factory()->hub()->create(['identifier' => 'AYMH']);
        $this->contract = Contract::factory()->create([
            'dep_airport_id' => $dep->id,
            'arr_airport_id' => $hub->id,
            'is_available' => true,
        ]);
    }

    public function test_takes_the_contract_for_the_signed_in_pilot(): void
    {
        $this->actingAs($this->user)
            ->post(route('contracts.take', $this->contract))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->contract->refresh();
        $this->assertSame($this->user->id, $this->contract->user_id);
        $this->assertFalse($this->contract->is_available);
    }

    public function test_cannot_take_another_pilots_contract(): void
    {
        $other = User::factory()->create();
        $this->contract->forceFill(['user_id' => $other->id, 'is_available' => false])->save();

        $this->actingAs($this->user)
            ->post(route('contracts.take', $this->contract))
            ->assertSessionHas('error');

        $this->assertSame($other->id, $this->contract->refresh()->user_id);
    }

    public function test_requires_login(): void
    {
        $this->post(route('contracts.take', $this->contract))->assertRedirect();

        $this->assertNull($this->contract->refresh()->user_id);
    }
}
