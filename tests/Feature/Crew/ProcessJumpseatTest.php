<?php

namespace Tests\Feature\Crew;

use App\Models\Airport;
use App\Models\Enums\TransactionTypes;
use App\Models\User;
use App\Services\Airports\CalcCostOfJumpseat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProcessJumpseatTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Airport $fromAirport;
    protected Airport $toAirport;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fromAirport = Airport::factory()->create([
            'identifier' => 'AYMR',
            'is_hub' => false
        ]);
        $this->toAirport = Airport::factory()->create([
            'identifier' => 'AYMH',
            'name' => 'Mount hagen',
            'lat' => -5.82781,
            'lon' => 144.29953,
            'is_hub' => false
        ]);
        $this->user = User::factory()->create([
            'current_airport_id' => $this->toAirport->id
        ]);
    }

    protected function giveBalance(User $user, float $amount): void
    {
        DB::table('user_accounts')->insert([
            'user_id' => $user->id, 'type' => TransactionTypes::Bonus, 'total' => $amount,
        ]);
    }

    public function test_user_moves_to_new_destination(): void
    {
        $this->giveBalance($this->user, 100000);

        $this->actingAs($this->user)->post('/jumpseat', ['icao' => 'AYMR'])
            ->assertSessionHas('success');

        $this->user->refresh();
        $this->assertEquals($this->fromAirport->id, $this->user->current_airport_id);
    }

    public function test_cost_added_to_user_transactions(): void
    {
        $this->giveBalance($this->user, 100000);
        Airport::factory()->create([
            'identifier' => 'PANC',
            'is_hub' => false,
        ]);
        $cost = (new CalcCostOfJumpseat())->execute('AYMH', 'PANC')['cost'];

        $this->actingAs($this->user)->post('/jumpseat', ['icao' => 'PANC']);

        $this->assertDatabaseHas('user_accounts', [
            'user_id' => $this->user->id,
            'type' => TransactionTypes::Jumpseat,
            'total' => -$cost,
        ]);
    }

    public function test_a_ticket_the_pilot_cannot_afford_is_refused(): void
    {
        $this->giveBalance($this->user, 1);

        $this->actingAs($this->user)->post('/jumpseat', ['icao' => 'AYMR'])
            ->assertSessionHasErrors('icao');

        $this->user->refresh();
        $this->assertEquals($this->toAirport->id, $this->user->current_airport_id);
        $this->assertDatabaseMissing('user_accounts', [
            'user_id' => $this->user->id,
            'type' => TransactionTypes::Jumpseat,
        ]);
    }

    public function test_hub_to_hub_is_free_even_when_overdrawn(): void
    {
        $fromHub = Airport::factory()->hub()->create(['identifier' => 'AYPY']);
        $toHub = Airport::factory()->hub()->create(['identifier' => 'PAMR']);
        $user = User::factory()->create(['current_airport_id' => $fromHub->id]);
        $this->giveBalance($user, -500);

        $this->actingAs($user)->post('/jumpseat', ['icao' => 'PAMR'])
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertEquals($toHub->id, $user->current_airport_id);
        $this->assertDatabaseMissing('user_accounts', [
            'user_id' => $user->id,
            'type' => TransactionTypes::Jumpseat,
        ]);
    }

    public function test_jumping_to_the_current_airport_is_refused(): void
    {
        $this->actingAs($this->user)->post('/jumpseat', ['icao' => 'AYMH'])
            ->assertSessionHas('error');
    }
}
