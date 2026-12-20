<?php

namespace Tests\Feature\Trips;

use App\Models\Enums\TripStatus;
use App\Models\User;

class FinaliseTripTest extends TripTestCase
{
    public function test_finalising_a_draft_plans_it(): void
    {
        $trip = $this->trip(['A', 'B']);

        $this->actingAs($this->user)
            ->post(route('trips.finalise', $trip))
            ->assertSessionHas('success');

        $this->assertSame(TripStatus::PLANNED, $trip->fresh()->status);
    }

    public function test_a_trip_needs_a_leg_to_be_finalised(): void
    {
        $trip = $this->trip(['A']);

        $this->actingAs($this->user)
            ->post(route('trips.finalise', $trip))
            ->assertSessionHas('error');

        $this->assertSame(TripStatus::DRAFT, $trip->fresh()->status);
    }

    public function test_only_one_trip_is_planned_or_flying_at_a_time(): void
    {
        $this->trip(['A', 'C'])->update(['status' => TripStatus::PLANNED]);
        $trip = $this->trip(['A', 'B']);

        $this->actingAs($this->user)
            ->post(route('trips.finalise', $trip))
            ->assertSessionHas('error');

        $this->assertSame(TripStatus::DRAFT, $trip->fresh()->status);
    }

    public function test_changing_a_planned_trip_puts_it_back_to_draft(): void
    {
        $trip = $this->trip(['A', 'B']);
        $trip->update(['status' => TripStatus::PLANNED]);

        $this->actingAs($this->user)
            ->post(route('trips.stops.store', $trip), ['icao' => 'TC']);

        $this->assertSame(TripStatus::DRAFT, $trip->fresh()->status);
    }

    public function test_renaming_keeps_it_planned(): void
    {
        $trip = $this->trip(['A', 'B']);
        $trip->update(['status' => TripStatus::PLANNED]);

        $this->actingAs($this->user)->patch(route('trips.update', $trip), ['name' => 'Loop']);

        $this->assertSame(TripStatus::PLANNED, $trip->fresh()->status);
    }

    public function test_changing_a_planned_trips_aircraft_puts_it_back_to_draft(): void
    {
        $trip = $this->trip(['A', 'B']);
        $trip->update(['status' => TripStatus::PLANNED]);

        $this->actingAs($this->user)
            ->patch(route('trips.update', $trip), ['aircraft' => $this->aircraft->registration, 'fleet_variant_id' => $this->variantId()])
            ->assertRedirect(route('trips.load', $trip));

        $this->assertSame(TripStatus::DRAFT, $trip->fresh()->status);
    }

    public function test_a_planned_trip_can_go_back_to_draft(): void
    {
        $trip = $this->trip(['A', 'B']);
        $trip->update(['status' => TripStatus::PLANNED]);

        $this->actingAs($this->user)->delete(route('trips.unfinalise', $trip));

        $this->assertSame(TripStatus::DRAFT, $trip->fresh()->status);
    }

    public function test_a_trip_being_flown_stays_flying_when_changed(): void
    {
        $trip = $this->trip(['A', 'B']);
        $trip->update(['status' => TripStatus::ACTIVE]);

        $this->actingAs($this->user)->post(route('trips.stops.store', $trip), ['icao' => 'TC']);
        $this->actingAs($this->user)->delete(route('trips.unfinalise', $trip));

        $this->assertSame(TripStatus::ACTIVE, $trip->fresh()->status);
    }

    public function test_only_the_owner_can_finalise(): void
    {
        $trip = $this->trip(['A', 'B']);

        $this->actingAs(User::factory()->create())
            ->post(route('trips.finalise', $trip))
            ->assertForbidden();
    }
}
