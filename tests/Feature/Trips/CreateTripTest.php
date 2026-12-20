<?php

namespace Tests\Feature\Trips;

use App\Models\Aircraft;
use App\Models\Enums\TripStatus;
use App\Models\Fleet;
use App\Models\Trip;

class CreateTripTest extends TripTestCase
{
    public function test_starts_a_draft_trip_at_the_pilots_airport(): void
    {
        $this->actingAs($this->user)
            ->post(route('trips.store'), ['aircraft' => $this->aircraft->registration, 'fleet_variant_id' => $this->variantId()])
            ->assertRedirect();

        $trip = Trip::sole();
        $this->assertSame($this->user->id, (int) $trip->user_id);
        $this->assertSame(TripStatus::DRAFT, $trip->status);
        $this->assertSame('TA trip', $trip->name);
        $this->assertSame($this->aircraft->id, (int) $trip->aircraft_id);
        $this->assertSame([$this->ap['A']->id], $trip->stops->pluck('airport_id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_planning_does_not_book_the_aircraft(): void
    {
        $this->actingAs($this->user)
            ->post(route('trips.store'), ['aircraft' => $this->aircraft->registration, 'fleet_variant_id' => $this->variantId()]);

        $this->assertNull($this->aircraft->fresh()->user_id);
    }

    public function test_refuses_an_aircraft_that_is_not_here(): void
    {
        $elsewhere = Aircraft::factory()->atAirport($this->ap['B'])->create(['fleet_id' => Fleet::factory()]);

        $this->actingAs($this->user)
            ->post(route('trips.store'), ['aircraft' => $elsewhere->registration, 'fleet_variant_id' => $elsewhere->fleet->variants->first()->id])
            ->assertSessionHas('error');

        $this->assertSame(0, Trip::count());
    }

    public function test_can_start_from_a_contract(): void
    {
        $contract = $this->contract('A', 'C');

        $this->actingAs($this->user)->post(route('trips.store'), [
            'aircraft' => $this->aircraft->registration,
            'fleet_variant_id' => $this->variantId(),
            'contract' => $contract->id,
        ]);

        $trip = Trip::sole();
        $this->assertTrue($trip->contracts->contains($contract));
        $this->assertSame(['TA', 'TC'], $trip->stops()->with('airport')->get()->pluck('airport.identifier')->all());
        $this->assertSame($this->user->id, (int) $contract->fresh()->user_id);
    }

    public function test_aircraft_page_lists_what_the_pilot_can_fly_here(): void
    {
        $this->actingAs($this->user)
            ->get(route('trips.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('aircraft', 1)->where('aircraft.0.registration', $this->aircraft->registration));
    }
}
