<?php

namespace Tests\Unit\Models;

use App\Models\Airport;
use App\Models\Contract;
use App\Models\Enums\TripStatus;
use App\Models\Trip;
use App\Models\TripStop;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripTest extends TestCase
{
    use RefreshDatabase;

    public function test_stops_come_in_order(): void
    {
        $trip = Trip::factory()->create();
        $second = Airport::factory()->create();
        $first = Airport::factory()->create();
        TripStop::factory()->create(['trip_id' => $trip->id, 'position' => 1, 'airport_id' => $second->id]);
        TripStop::factory()->create(['trip_id' => $trip->id, 'position' => 0, 'airport_id' => $first->id]);

        $this->assertEquals([$first->id, $second->id], $trip->stops->pluck('airport_id')->all());
    }

    public function test_a_new_trip_is_a_draft(): void
    {
        $trip = Trip::factory()->create();

        $this->assertSame(TripStatus::DRAFT, $trip->fresh()->status);
    }

    public function test_a_contract_is_in_one_trip_at_most(): void
    {
        $contract = Contract::factory()->create();
        Trip::factory()->create()->contracts()->attach($contract);

        $this->expectException(QueryException::class);
        Trip::factory()->create()->contracts()->attach($contract);
    }
}
