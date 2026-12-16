<?php

namespace Tests\Feature\Trips;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Contract;
use App\Models\Fleet;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A pilot at TA with a fleet aircraft, and airports TB, TC and TD due east
 * of it, about 60 nm apart.
 */
abstract class TripTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Aircraft $aircraft;

    /** @var array<string, Airport> */
    protected array $ap = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['A', 'B', 'C', 'D'] as $i => $name) {
            $this->ap[$name] = Airport::factory()->create(['identifier' => 'T'.$name, 'lat' => 0, 'lon' => $i, 'is_hub' => $name === 'A']);
        }
        $this->user = User::factory()->create(['current_airport_id' => $this->ap['A']->id]);
        $this->aircraft = Aircraft::factory()->atAirport($this->ap['A'])->create(['fleet_id' => Fleet::factory()]);
    }

    protected function variantId(): int
    {
        return $this->aircraft->fleet->variants->first()->id;
    }

    /** @param list<string> $stops */
    protected function trip(array $stops = ['A'], ?User $user = null): Trip
    {
        $trip = Trip::factory()->create([
            'user_id' => ($user ?? $this->user)->id,
            'aircraft_id' => $this->aircraft->id,
            'fleet_variant_id' => $this->variantId(),
        ]);
        foreach ($stops as $i => $name) {
            $trip->stops()->create(['position' => $i, 'airport_id' => $this->ap[$name]->id]);
        }

        return $trip;
    }

    protected function contract(string $from, string $to, array $attributes = []): Contract
    {
        return Contract::factory()->create([
            'dep_airport_id' => $this->ap[$from]->id,
            'current_airport_id' => $this->ap[$from]->id,
            'arr_airport_id' => $this->ap[$to]->id,
            'is_available' => true,
            ...$attributes,
        ]);
    }
}
