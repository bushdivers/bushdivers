<?php

namespace Tests\Feature\Trips;

use App\Models\Airport;
use App\Models\Trip;

class FindTripContractsTest extends TripTestCase
{
    /**
     * @param array<string, mixed> $query
     * @return list<int>
     */
    private function found(array $query, Trip $trip): array
    {
        $ids = [];
        $this->actingAs($this->user)
            ->get(route('trips.load', ['trip' => $trip, ...$query]))
            ->assertOk()
            ->assertInertia(function ($page) use (&$ids) {
                $page->loadDeferredProps(function ($page) use (&$ids) {
                    $ids = collect($page->toArray()['props']['candidates'])->pluck('contract.id')->all();
                });
            });
        sort($ids);

        return $ids;
    }

    public function test_leg_lists_contracts_riding_that_leg(): void
    {
        $trip = $this->trip(['A', 'B', 'C']);
        $rides = $this->contract('A', 'C');
        $this->contract('A', 'B'); // leaves before leg 1
        $this->contract('C', 'A'); // goes backwards

        $this->assertSame([$rides->id], $this->found(['scope' => 'leg', 'leg' => 1], $trip));
    }

    public function test_trip_lists_contracts_near_the_route_going_forwards(): void
    {
        $trip = $this->trip(['A', 'D']);
        $near = Airport::factory()->create(['identifier' => 'TN', 'lat' => 0.2, 'lon' => 1.5]); // ~12 nm off the line
        $far = Airport::factory()->create(['identifier' => 'TF', 'lat' => 2, 'lon' => 1.5]);
        $onTheWay = $this->contract('B', 'D');
        $viaNear = $this->contract('A', 'B', ['arr_airport_id' => $near->id]);
        $this->contract('A', 'B', ['arr_airport_id' => $far->id]);
        $this->contract('D', 'A'); // backwards

        $this->assertSame([$onTheWay->id, $viaNear->id], $this->found(['scope' => 'trip', 'radius' => 25], $trip));
        $this->assertSame([$onTheWay->id], $this->found(['scope' => 'trip', 'radius' => 10], $trip));
    }

    public function test_anywhere_lists_contracts_to_or_from_an_airport(): void
    {
        $trip = $this->trip(['A']);
        $from = $this->contract('C', 'D');
        $to = $this->contract('B', 'C');
        $this->contract('B', 'D');

        $this->assertSame([$from->id, $to->id], $this->found(['scope' => 'anywhere', 'icao' => 'tc'], $trip));
    }

    public function test_includes_the_pilots_own_contracts_not_in_a_trip(): void
    {
        $trip = $this->trip(['A', 'B']);
        $mine = $this->contract('A', 'B', ['is_available' => false, 'user_id' => $this->user->id]);
        $planned = $this->contract('A', 'B', ['is_available' => false, 'user_id' => $this->user->id]);
        $this->contract('A', 'B', ['is_available' => false, 'user_id' => $this->user->id, 'expires_at' => now()->subHour()]);
        $this->trip()->contracts()->attach($planned);

        $this->assertSame([$mine->id], $this->found(['scope' => 'leg', 'leg' => 0], $trip));
    }

    public function test_an_airport_search_says_when_the_airport_is_low_on_contracts(): void
    {
        $quiet = Airport::factory()->nearby($this->ap['A'])->create(['identifier' => 'QUIET', 'size' => 1]);
        Airport::factory()->nearby($quiet)->count(5)->create();
        $trip = $this->trip(['A']);

        $this->actingAs($this->user)
            ->get(route('trips.load', ['trip' => $trip, 'scope' => 'anywhere', 'icao' => 'quiet']))
            ->assertInertia(fn ($page) => $page
                ->where('search.airport_found', true)
                ->where('search.needs_contracts', true));

        // Loading the page never generates them; the page asks.
        $this->assertSame(0, \App\Models\Contract::where('dep_airport_id', $quiet->id)->count());
    }

    public function test_an_airport_search_says_when_there_is_no_such_airport(): void
    {
        $trip = $this->trip(['A']);

        $this->actingAs($this->user)
            ->get(route('trips.load', ['trip' => $trip, 'scope' => 'anywhere', 'icao' => 'NOPE']))
            ->assertInertia(fn ($page) => $page
                ->where('search.airport_found', false)
                ->where('search.needs_contracts', false));
    }
}
