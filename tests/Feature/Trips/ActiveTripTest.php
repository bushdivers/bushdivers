<?php

namespace Tests\Feature\Trips;

use App\Models\Enums\TripStatus;

class ActiveTripTest extends TripTestCase
{
    public function test_home_leads_with_the_trip_being_flown(): void
    {
        $this->trip(['A', 'B'])->update(['name' => 'Western loop', 'status' => TripStatus::ACTIVE]);

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('trip.name', 'Western loop')
                ->has('trip.legs', 1)
                ->where('activeTrips', 1));
    }

    public function test_drafts_are_not_on_home(): void
    {
        $this->trip(['A', 'B']);

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('trip', null)->where('activeTrips', 0));
    }

    public function test_home_leads_with_a_planned_trip(): void
    {
        $this->trip(['A', 'B'])->update(['status' => TripStatus::PLANNED]);

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('trip.status', 'planned')->where('activeTrips', 1));
    }
}
