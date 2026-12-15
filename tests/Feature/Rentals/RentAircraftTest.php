<?php

namespace Tests\Feature\Rentals;

use App\Models\Airport;
use App\Models\Fleet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentAircraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_rents_at_a_large_airport(): void
    {
        $airport = Airport::factory()->create(['size' => 4, 'is_hub' => false]);
        $user = User::factory()->create(['current_airport_id' => $airport->id]);
        $fleet = Fleet::factory()->create(['is_rental' => true]);

        $this->actingAs($user)->post('/rentals', ['aircraft' => $fleet->id])
            ->assertSessionHas('success', 'Aircraft rented');

        $this->assertDatabaseHas('rentals', ['user_id' => $user->id, 'fleet_id' => $fleet->id, 'is_active' => true]);
    }

    public function test_refuses_a_small_airport(): void
    {
        $airport = Airport::factory()->create(['size' => 2, 'is_hub' => false]);
        $user = User::factory()->create(['current_airport_id' => $airport->id]);
        $fleet = Fleet::factory()->create(['is_rental' => true]);

        $this->actingAs($user)->post('/rentals', ['aircraft' => $fleet->id])
            ->assertSessionHas('error', 'This aircraft cannot be rented here');

        $this->assertDatabaseMissing('rentals', ['user_id' => $user->id]);
    }
}
