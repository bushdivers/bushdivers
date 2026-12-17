<?php

namespace Tests\Feature\Trips;

use App\Events\PirepFiled;
use App\Listeners\CompleteTrip;
use App\Models\Aircraft;
use App\Models\Enums\PirepState;
use App\Models\Enums\TripStatus;
use App\Models\Pirep;
use App\Models\Trip;

class DispatchTripLegTest extends TripTestCase
{
    /** @return array<string, mixed> */
    private function dispatchBody(Trip $trip, array $cargo): array
    {
        return [
            'aircraft' => $this->aircraft->registration,
            'fleet_variant_id' => $this->variantId(),
            'fuel' => $this->aircraft->fuel_onboard,
            'destination' => 'TB',
            'cargo' => $cargo,
            'is_empty' => $cargo === [],
            'tour' => null,
            'trip' => $trip->id,
        ];
    }

    public function test_dispatch_fills_in_the_next_leg(): void
    {
        $trip = $this->trip(['A', 'B', 'C']);
        $trip->update(['status' => TripStatus::PLANNED]);
        $contract = $this->contract('A', 'C', ['is_available' => false, 'user_id' => $this->user->id]);
        $trip->contracts()->attach($contract);

        $this->actingAs($this->user)
            ->get(route('dispatch', ['trip' => $trip->id]))
            ->assertInertia(fn ($page) => $page
                ->where('tripLeg.leg', 0)
                ->where('tripLeg.destination', 'TB')
                ->where('tripLeg.aircraft_id', $this->aircraft->id)
                ->where('tripLeg.contracts', [$contract->id]));
    }

    public function test_no_leg_to_fill_in_for_a_draft(): void
    {
        $trip = $this->trip(['A', 'B']);

        $this->actingAs($this->user)
            ->get(route('dispatch', ['trip' => $trip->id]))
            ->assertInertia(fn ($page) => $page->where('tripLeg', null));
    }

    public function test_no_leg_to_fill_in_away_from_its_start(): void
    {
        $trip = $this->trip(['B', 'C']);
        $trip->update(['status' => TripStatus::PLANNED]);

        $this->actingAs($this->user)
            ->get(route('dispatch', ['trip' => $trip->id]))
            ->assertInertia(fn ($page) => $page->where('tripLeg', null));
    }

    public function test_dispatching_a_leg_records_the_trip_and_starts_it(): void
    {
        $trip = $this->trip(['A', 'B']);
        $trip->update(['status' => TripStatus::PLANNED]);

        $this->actingAs($this->user)
            ->post(route('dispatch.create'), $this->dispatchBody($trip, []))
            ->assertSessionHas('success');

        $this->assertSame($trip->id, (int) Pirep::sole()->trip_id);
        $this->assertSame(TripStatus::ACTIVE, $trip->fresh()->status);
    }

    public function test_cannot_fly_a_draft(): void
    {
        $trip = $this->trip(['A', 'B']);

        $this->actingAs($this->user)
            ->post(route('dispatch.create'), $this->dispatchBody($trip, []))
            ->assertSessionHas('error');

        $this->assertSame(0, Pirep::count());
    }

    public function test_a_leg_must_go_to_the_trips_next_stop(): void
    {
        $trip = $this->trip(['A', 'B', 'C']);
        $trip->update(['status' => TripStatus::PLANNED]);

        $this->actingAs($this->user)
            ->post(route('dispatch.create'), [...$this->dispatchBody($trip, []), 'destination' => 'TD'])
            ->assertSessionHas('error', 'The next leg of '.$trip->name.' goes to TB');

        $this->assertSame(0, Pirep::count());
        $this->assertSame(TripStatus::PLANNED, $trip->fresh()->status);
    }

    public function test_a_leg_must_be_flown_in_the_trips_aircraft(): void
    {
        $trip = $this->trip(['A', 'B']);
        $trip->update(['status' => TripStatus::PLANNED]);
        $other = Aircraft::factory()->atAirport($this->ap['A'])->create(['fleet_id' => $this->aircraft->fleet_id]);

        $this->actingAs($this->user)
            ->post(route('dispatch.create'), [...$this->dispatchBody($trip, []), 'aircraft' => $other->registration])
            ->assertSessionHas('error', $trip->name.' is planned for a different aircraft');

        $this->assertSame(0, Pirep::count());
    }

    public function test_a_leg_must_start_where_the_trip_has_reached(): void
    {
        $trip = $this->trip(['B', 'A']);
        $trip->update(['status' => TripStatus::PLANNED]);

        $this->actingAs($this->user)
            ->post(route('dispatch.create'), [...$this->dispatchBody($trip, []), 'destination' => 'TA'])
            ->assertSessionHas('error', 'You are not at the start of the next leg of '.$trip->name);

        $this->assertSame(0, Pirep::count());
    }

    public function test_the_trip_completes_when_its_last_leg_is_filed(): void
    {
        $trip = $this->trip(['A', 'B', 'C']);
        $first = Pirep::factory()->create(['trip_id' => $trip->id, 'state' => PirepState::ACCEPTED]);

        app(CompleteTrip::class)->handle(new PirepFiled($first));
        $this->assertSame(TripStatus::DRAFT, $trip->fresh()->status);

        $last = Pirep::factory()->create(['trip_id' => $trip->id, 'state' => PirepState::REVIEW]);
        app(CompleteTrip::class)->handle(new PirepFiled($last));
        $this->assertSame(TripStatus::COMPLETED, $trip->fresh()->status);
    }
}
