<?php

namespace Tests\Feature\Crew;

use App\Models\Airport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchJumpseatTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $jacksons = Airport::factory()->hub()->create([
            'identifier' => 'AYPY', 'name' => 'Jacksons International', 'lat' => -9.44338, 'lon' => 147.22005,
        ]);
        $this->user = User::factory()->create(['current_airport_id' => $jacksons->id]);
    }

    public function test_finds_airports_by_icao_prefix_with_distance_and_fare(): void
    {
        Airport::factory()->create(['identifier' => 'AYMR', 'name' => 'Moro', 'lat' => -6.36188, 'lon' => 143.23070]);
        Airport::factory()->hub()->create(['identifier' => 'AYMH', 'name' => 'Mount Hagen', 'lat' => -5.82781, 'lon' => 144.29953]);
        Airport::factory()->create(['identifier' => 'PAMR', 'name' => 'Merrill Field']);

        $response = $this->actingAs($this->user)->getJson('/api/jumpseat/search?q=aym')->assertOk();

        $airports = collect($response->json('airports'));
        $this->assertEqualsCanonicalizing(['AYMR', 'AYMH'], $airports->pluck('identifier')->all());
        // Nearest first.
        $this->assertSame('AYMH', $airports[0]['identifier']);
        $this->assertEquals(0, $airports[0]['cost']);
        $this->assertTrue($airports[0]['isHub']);
        $moro = $airports->firstWhere('identifier', 'AYMR');
        $this->assertEquals(round($moro['distance'] * 0.25, 2), $moro['cost']);
    }

    public function test_finds_airports_by_name_after_icao_matches(): void
    {
        Airport::factory()->create(['identifier' => 'AYMO', 'name' => 'Momote', 'lat' => -2.06, 'lon' => 147.42]);
        Airport::factory()->create(['identifier' => 'AYMR', 'name' => 'Moro', 'lat' => -6.36, 'lon' => 143.23]);
        Airport::factory()->create(['identifier' => 'PAMO', 'name' => 'Mosquito Creek', 'lat' => -9.5, 'lon' => 147.3]);
        Airport::factory()->create(['identifier' => 'MOXX', 'name' => 'Far Field', 'lat' => 50, 'lon' => 0]);

        $response = $this->actingAs($this->user)->getJson('/api/jumpseat/search?q=mo')->assertOk();

        $this->assertSame(['MOXX', 'PAMO', 'AYMR', 'AYMO'], collect($response->json('airports'))->pluck('identifier')->all());
    }

    public function test_leaves_out_the_current_airport_and_closed_ones(): void
    {
        Airport::factory()->create(['identifier' => 'AYPA', 'closed' => true]);

        $response = $this->actingAs($this->user)->getJson('/api/jumpseat/search?q=AYP')->assertOk();

        $this->assertSame([], $response->json('airports'));
    }

    public function test_needs_at_least_two_characters(): void
    {
        $this->actingAs($this->user)->getJson('/api/jumpseat/search?q=A')->assertStatus(422);
    }
}
