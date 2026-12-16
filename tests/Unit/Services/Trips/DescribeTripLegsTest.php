<?php

namespace Tests\Unit\Services\Trips;

use App\Models\Airport;
use App\Models\Contract;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Models\Trip;
use App\Services\Trips\DescribeTripLegs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DescribeTripLegsTest extends TestCase
{
    use RefreshDatabase;

    protected Trip $trip;

    /** @var array<string, Airport> */
    protected array $ap;

    /** @var array<string, Contract> */
    protected array $c = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->trip = Trip::factory()->create();
        foreach (['A', 'B', 'C', 'D'] as $i => $name) {
            $this->ap[$name] = Airport::factory()->create(['lat' => 0, 'lon' => $i]);
            $this->trip->stops()->create(['position' => $i, 'airport_id' => $this->ap[$name]->id]);
        }
        // A to B and C; at B, on to C and D; at C, on to D
        foreach (['AB', 'AC', 'BC', 'BD', 'CD'] as $route) {
            $this->c[$route] = Contract::factory()->create([
                'dep_airport_id' => $this->ap[$route[0]]->id,
                'current_airport_id' => $this->ap[$route[0]]->id,
                'arr_airport_id' => $this->ap[$route[1]]->id,
            ]);
            $this->trip->contracts()->attach($this->c[$route]);
        }
    }

    /** @return list<int> */
    private function ids(string ...$routes): array
    {
        $ids = array_map(fn ($r) => $this->c[$r]->id, $routes);
        sort($ids);

        return $ids;
    }

    /**
     * @param list<int> $ids
     * @return list<int>
     */
    private function sorted(array $ids): array
    {
        sort($ids);

        return $ids;
    }

    public function test_each_leg_carries_everything_on_board_for_that_hop(): void
    {
        $legs = (new DescribeTripLegs())->execute($this->trip)['legs'];

        $this->assertCount(3, $legs);
        $this->assertSame($this->ids('AB', 'AC'), $this->sorted($legs[0]['on_board']));
        $this->assertSame($this->ids('AC', 'BC', 'BD'), $this->sorted($legs[1]['on_board']));
        $this->assertSame($this->ids('BD', 'CD'), $this->sorted($legs[2]['on_board']));
        $this->assertSame($this->ids('BC', 'BD'), $this->sorted($legs[1]['board']));
        $this->assertSame($this->ids('AB'), $this->sorted($legs[0]['leave']));
        $this->assertEqualsWithDelta(60, $legs[0]['distance'], 1);
    }

    public function test_a_contract_whose_stops_are_not_in_order_is_off_the_route(): void
    {
        $back = Contract::factory()->create([
            'dep_airport_id' => $this->ap['C']->id,
            'current_airport_id' => $this->ap['C']->id,
            'arr_airport_id' => $this->ap['A']->id,
        ]);
        $this->trip->contracts()->attach($back);

        $this->assertSame([$back->id], (new DescribeTripLegs())->execute($this->trip->fresh())['off_route']);
    }

    public function test_the_trip_reaches_a_stop_per_leg_dispatched_but_not_rejected(): void
    {
        Pirep::factory()->create(['trip_id' => $this->trip->id, 'state' => PirepState::ACCEPTED]);
        Pirep::factory()->create(['trip_id' => $this->trip->id, 'state' => PirepState::REJECTED]);

        $this->assertSame(1, (new DescribeTripLegs())->stopReached($this->trip));
    }
}
