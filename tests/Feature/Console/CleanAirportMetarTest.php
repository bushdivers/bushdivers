<?php

namespace Tests\Feature\Console;

use App\Models\Airport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CleanAirportMetarTest extends TestCase
{
    use RefreshDatabase;

    public function test_clears_weather_stations_older_than_the_cutoff_only(): void
    {
        $stale = Airport::factory()->create(['primary_metar' => 'AYMH', 'secondary_metar' => 'AYGA', 'metar_added_at' => now()->subMonths(7)]);
        $fresh = Airport::factory()->create(['primary_metar' => 'AYMH', 'secondary_metar' => 'AYGA', 'metar_added_at' => now()->subMonths(2)]);

        $this->artisan('va:clear-airport-weather')->assertSuccessful();

        $this->assertDatabaseHas('airports', ['id' => $stale->id, 'primary_metar' => null, 'secondary_metar' => null, 'metar_added_at' => null]);
        $this->assertDatabaseHas('airports', ['id' => $fresh->id, 'primary_metar' => 'AYMH']);

        $this->artisan('va:clear-airport-weather', ['--months' => 1])->assertSuccessful();
        $this->assertDatabaseHas('airports', ['id' => $fresh->id, 'primary_metar' => null]);
    }
}
