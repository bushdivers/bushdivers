<?php

namespace Tests\Feature\Airport;

use App\Models\Airport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ShowAirportMetarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_returns_the_primary_metar(): void
    {
        Airport::factory()->create([
            'identifier' => 'AYHG',
            'primary_metar' => 'AYHG',
            'metar_added_at' => now(),
        ]);
        Cache::put('metar:AYHG', ['icao' => 'AYHG', 'raw_text' => 'AYHG 140700Z 09008KT 9999 FEW045'], 60);

        $this->getJson(route('airport.metar', ['icao' => 'ayhg']))
            ->assertOk()
            ->assertJsonPath('metar.raw_text', 'AYHG 140700Z 09008KT 9999 FEW045');
    }

    public function test_returns_null_when_there_is_no_station(): void
    {
        Airport::factory()->create(['identifier' => 'AYHG', 'metar_added_at' => now()]);

        $this->getJson(route('airport.metar', ['icao' => 'AYHG']))
            ->assertOk()
            ->assertJsonPath('metar', null);
    }

    public function test_unknown_airport_is_not_found(): void
    {
        $this->getJson(route('airport.metar', ['icao' => 'NOPE']))->assertNotFound();
    }
}
