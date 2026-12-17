<?php

namespace Tests\Feature\Trips;

use App\Models\Enums\PirepState;
use App\Models\Enums\TripStatus;
use App\Models\Pirep;
use App\Models\Trip;
use App\Models\User;

class EditTripTest extends TripTestCase
{
    /** @return list<string> */
    private function route(Trip $trip): array
    {
        return $trip->stops()->with('airport')->get()->pluck('airport.identifier')->all();
    }

    public function test_adding_a_contract_takes_it_and_adds_its_stops(): void
    {
        $trip = $this->trip(['A', 'B']);
        $contract = $this->contract('B', 'D');

        $this->actingAs($this->user)
            ->post(route('trips.contracts.store', [$trip, $contract]))
            ->assertSessionHas('success');

        $this->assertSame(['TA', 'TB', 'TD'], $this->route($trip));
        $this->assertSame($this->user->id, (int) $contract->fresh()->user_id);
        $this->assertFalse($contract->fresh()->is_available);
    }

    public function test_a_stop_on_the_way_goes_in_between(): void
    {
        $trip = $this->trip(['A', 'D']);

        $this->actingAs($this->user)->post(route('trips.contracts.store', [$trip, $this->contract('B', 'C')]));

        $this->assertSame(['TA', 'TB', 'TC', 'TD'], $this->route($trip));
    }

    public function test_cannot_add_another_pilots_contract(): void
    {
        $trip = $this->trip();
        $contract = $this->contract('A', 'B', ['is_available' => false, 'user_id' => User::factory()->create()->id]);

        $this->actingAs($this->user)
            ->post(route('trips.contracts.store', [$trip, $contract]))
            ->assertSessionHas('error');

        $this->assertSame(0, $trip->contracts()->count());
    }

    public function test_a_contract_is_in_one_trip_at_most(): void
    {
        $contract = $this->contract('A', 'B');
        $this->trip()->contracts()->attach($contract);
        $other = $this->trip();

        $this->actingAs($this->user)
            ->post(route('trips.contracts.store', [$other, $contract]))
            ->assertSessionHas('error');
    }

    public function test_cannot_change_another_pilots_trip(): void
    {
        $trip = $this->trip(['A'], User::factory()->create());

        $this->actingAs($this->user)
            ->post(route('trips.contracts.store', [$trip, $this->contract('A', 'B')]))
            ->assertForbidden();
        $this->actingAs($this->user)->get(route('trips.load', $trip))->assertForbidden();
        $this->actingAs($this->user)->delete(route('trips.destroy', $trip))->assertForbidden();
    }

    public function test_removing_a_contract_keeps_it_taken(): void
    {
        $trip = $this->trip(['A', 'B']);
        $contract = $this->contract('A', 'B', ['is_available' => false, 'user_id' => $this->user->id]);
        $trip->contracts()->attach($contract);

        $this->actingAs($this->user)->delete(route('trips.contracts.destroy', [$trip, $contract]));

        $this->assertSame(0, $trip->contracts()->count());
        $this->assertSame($this->user->id, (int) $contract->fresh()->user_id);
    }

    public function test_releasing_a_contract_takes_it_out_of_its_trip(): void
    {
        $trip = $this->trip(['A', 'B']);
        $contract = $this->contract('A', 'B', ['is_available' => false, 'user_id' => $this->user->id]);
        $trip->contracts()->attach($contract);

        $this->actingAs($this->user)->post(route('contracts.release', $contract));

        $this->assertSame(0, $trip->contracts()->count());
    }

    public function test_adds_and_removes_a_stop(): void
    {
        $trip = $this->trip(['A', 'C']);

        $this->actingAs($this->user)->post(route('trips.stops.store', $trip), ['icao' => 'tb', 'position' => 1])->assertSessionHasNoErrors();
        $this->assertSame(['TA', 'TB', 'TC'], $this->route($trip));

        $stop = $trip->stops()->where('airport_id', $this->ap['B']->id)->first();
        $this->actingAs($this->user)->delete(route('trips.stops.destroy', [$trip, $stop]));
        $this->assertSame(['TA', 'TC'], $this->route($trip));
        $this->assertSame([0, 1], $trip->stops()->pluck('position')->all());
    }

    public function test_cannot_remove_a_stop_a_contract_needs_or_the_start(): void
    {
        $trip = $this->trip(['A', 'B']);
        $trip->contracts()->attach($this->contract('A', 'B', ['user_id' => $this->user->id]));
        [$start, $end] = $trip->stops()->get()->all();

        $this->actingAs($this->user)->delete(route('trips.stops.destroy', [$trip, $end]))->assertSessionHas('error');
        $this->actingAs($this->user)->delete(route('trips.stops.destroy', [$trip, $start]))->assertSessionHas('error');
        $this->assertSame(2, $trip->stops()->count());
    }

    public function test_cannot_stop_twice_in_a_row_at_the_same_airport(): void
    {
        $trip = $this->trip(['A', 'B']);

        $this->actingAs($this->user)->post(route('trips.stops.store', $trip), ['icao' => 'TB'])->assertSessionHasErrors('icao');
    }

    public function test_deleting_a_trip_keeps_its_contracts_taken(): void
    {
        $trip = $this->trip(['A', 'B']);
        $contract = $this->contract('A', 'B', ['is_available' => false, 'user_id' => $this->user->id]);
        $trip->contracts()->attach($contract);

        $this->actingAs($this->user)->delete(route('trips.destroy', $trip))->assertRedirect(route('trips.index'));

        $this->assertNull($trip->fresh());
        $this->assertSame($this->user->id, (int) $contract->fresh()->user_id);
    }

    public function test_renames_a_trip(): void
    {
        $trip = $this->trip();

        $this->actingAs($this->user)->patch(route('trips.update', $trip), ['name' => 'Western loop']);

        $this->assertSame('Western loop', $trip->fresh()->name);
    }

    public function test_shows_the_aircraft_step_for_a_draft(): void
    {
        $trip = $this->trip(['A', 'B']);

        $this->actingAs($this->user)
            ->get(route('trips.aircraft', $trip))
            ->assertInertia(fn ($page) => $page
                ->component('Trips/Create')
                ->where('airport.identifier', 'TA')
                ->where('trip.id', $trip->id)
                ->has('aircraft', 1));
    }

    public function test_the_aircraft_step_is_closed_once_flying(): void
    {
        $trip = $this->trip(['A', 'B']);
        $trip->update(['status' => TripStatus::ACTIVE]);

        $this->actingAs($this->user)
            ->get(route('trips.aircraft', $trip))
            ->assertRedirect(route('trips.show', $trip));
    }

    public function test_only_the_owner_sees_the_aircraft_step(): void
    {
        $trip = $this->trip(['A']);

        $this->actingAs(User::factory()->create())
            ->get(route('trips.aircraft', $trip))
            ->assertForbidden();
    }

    public function test_changing_the_aircraft_goes_on_to_the_load(): void
    {
        $trip = $this->trip(['A', 'B']);

        $this->actingAs($this->user)
            ->patch(route('trips.update', $trip), ['aircraft' => $this->aircraft->registration, 'fleet_variant_id' => $this->variantId()])
            ->assertRedirect(route('trips.load', $trip));

        $this->assertSame($this->aircraft->id, (int) $trip->fresh()->aircraft_id);
    }

    public function test_the_flown_part_of_the_route_cannot_change(): void
    {
        $trip = $this->trip(['A', 'B', 'C']);
        $trip->update(['status' => TripStatus::ACTIVE]);
        // The first leg (A to B) has been filed, so the trip has reached B.
        Pirep::factory()->create(['user_id' => $this->user->id, 'trip_id' => $trip->id, 'state' => PirepState::ACCEPTED]);
        [, $b] = $trip->stops()->get()->all();

        $this->actingAs($this->user)->post(route('trips.stops.store', $trip), ['icao' => 'TD', 'position' => 1])
            ->assertSessionHasErrors(['icao' => 'That part of the trip has already been flown']);
        $this->actingAs($this->user)->delete(route('trips.stops.destroy', [$trip, $b]))
            ->assertSessionHas('error', 'That stop has already been flown');

        $this->assertSame(['TA', 'TB', 'TC'], $this->route($trip));
    }

    public function test_cannot_add_an_expired_or_completed_contract(): void
    {
        $trip = $this->trip(['A', 'B']);
        $expired = $this->contract('A', 'B', ['expires_at' => now()->subHour()]);
        $completed = $this->contract('A', 'B', ['is_completed' => true]);

        $this->actingAs($this->user)->post(route('trips.contracts.store', [$trip, $expired]))
            ->assertSessionHas('error', 'That contract has expired');
        $this->actingAs($this->user)->post(route('trips.contracts.store', [$trip, $completed]))
            ->assertSessionHas('error', 'That contract is no longer available');

        $this->assertSame(0, $trip->contracts()->count());
        $this->assertTrue($expired->fresh()->is_available);
    }
}
