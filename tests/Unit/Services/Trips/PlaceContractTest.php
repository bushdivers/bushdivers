<?php

namespace Tests\Unit\Services\Trips;

use App\Models\Airport;
use App\Models\Contract;
use App\Services\Trips\PlaceContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlaceContractTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, Airport> Due east of each other, about 60 nm apart */
    protected array $ap;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['A' => 0, 'B' => 1, 'E' => 1.5, 'C' => 2, 'D' => 3] as $name => $lon) {
            $this->ap[$name] = Airport::factory()->create(['identifier' => 'T'.$name, 'lat' => 0, 'lon' => $lon]);
        }
    }

    private function contract(string $from, string $to): Contract
    {
        return Contract::factory()->create([
            'dep_airport_id' => $this->ap[$from]->id,
            'current_airport_id' => $this->ap[$from]->id,
            'arr_airport_id' => $this->ap[$to]->id,
        ]);
    }

    /** @return list<Airport> */
    private function route(string ...$names): array
    {
        return array_map(fn ($n) => $this->ap[$n], $names);
    }

    public function test_a_contract_on_the_route_rides_the_legs_between_its_stops(): void
    {
        $place = (new PlaceContract())->execute($this->route('A', 'B', 'C', 'D'), $this->contract('A', 'C'), 0);

        $this->assertSame([], $place['inserts']);
        $this->assertSame([0, 1], $place['legs']);
        $this->assertFalse($place['extends']);
        $this->assertEquals(0, $place['detour']);
    }

    public function test_a_destination_past_the_end_is_added_at_the_end(): void
    {
        $place = (new PlaceContract())->execute($this->route('A', 'B', 'C'), $this->contract('B', 'D'), 0);

        $this->assertSame(3, $place['inserts'][0]['position']);
        $this->assertSame('TD', $place['inserts'][0]['airport']->identifier);
        $this->assertSame([1], $place['legs']);
        $this->assertTrue($place['extends']);
        $this->assertEqualsWithDelta(60, $place['detour'], 1);
    }

    public function test_an_airport_on_the_way_is_inserted_where_it_adds_least(): void
    {
        $place = (new PlaceContract())->execute($this->route('A', 'B', 'C', 'D'), $this->contract('E', 'D'), 0);

        $this->assertSame(2, $place['inserts'][0]['position']);
        $this->assertSame([1, 2], $place['legs']);
        $this->assertEqualsWithDelta(0, $place['detour'], 0.5);
    }

    public function test_never_boards_before_the_stop_reached(): void
    {
        // The trip is at B; cargo waiting at A means going back for it
        $place = (new PlaceContract())->execute($this->route('A', 'B', 'C'), $this->contract('A', 'C'), 1);

        $this->assertSame(2, $place['inserts'][0]['position']);
        $this->assertSame('TA', $place['inserts'][0]['airport']->identifier);
        $this->assertGreaterThan(100, $place['detour']);
    }
}
