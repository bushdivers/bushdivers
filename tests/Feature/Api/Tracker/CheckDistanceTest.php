<?php

namespace Tests\Feature\Api\Tracker;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CheckDistanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_needs_a_token(): void
    {
        $this->postJson('/api/tracker/distance', [])->assertUnauthorized();
    }

    public function test_returns_the_distance_between_two_points(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);

        // About 60 nm: one degree of latitude.
        $distance = $this->postJson('/api/tracker/distance', [
            'StartLat' => 0, 'StartLon' => 0, 'EndLat' => 1, 'EndLon' => 0,
        ])->assertOk()->json();

        $this->assertEqualsWithDelta(60, $distance, 1);
    }
}
