<?php

namespace Tests\Unit\Services\Pirep;

use App\Models\Airport;
use App\Models\FlightLog;
use App\Models\Pirep;
use App\Services\Pireps\DescribeFlight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DescribeFlightTest extends TestCase
{
    // Factories save related rows (users, aircraft) even on make().
    use RefreshDatabase;

    protected DescribeFlight $describe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->describe = new DescribeFlight();
    }

    /** Due north, about 60 nm (one degree of latitude). */
    private function pirep(array $attributes = []): Pirep
    {
        $pirep = Pirep::factory()->make(array_merge([
            'distance' => 63,
            'fuel_used' => 20,
            'planned_fuel' => 30,
            'landing_rate' => -150,
            'landing_pitch' => -6,
            'landing_bank' => 1,
            'landing_lat' => -9,
            'landing_lon' => 147,
        ], $attributes));
        $pirep->setRelation('depAirport', Airport::factory()->make(['identifier' => 'AAAA', 'lat' => -10, 'lon' => 147]));
        $pirep->setRelation('arrAirport', Airport::factory()->make(['identifier' => 'BBBB', 'lat' => -9, 'lon' => 147]));

        return $pirep;
    }

    private function log(float $lat, float $lon, int $altitude = 5000, float $vs = 0, int $gs = 90): FlightLog
    {
        return FlightLog::factory()->make(['lat' => $lat, 'lon' => $lon, 'altitude' => $altitude, 'vs' => $vs, 'ground_speed' => $gs]);
    }

    public function test_bands_follow_the_touchdown_rate_either_sign(): void
    {
        $this->assertNull(DescribeFlight::band(null));
        $this->assertSame('Butter', DescribeFlight::band(-150));
        $this->assertSame('Smooth', DescribeFlight::band(200));
        $this->assertSame('Firm', DescribeFlight::band('-455'));
        $this->assertSame('Hard', DescribeFlight::band(1845));
    }

    public function test_route_compares_flown_to_direct_with_fuel(): void
    {
        $result = $this->describe->execute($this->pirep(), collect());

        $this->assertSame('Flew 63 nm against 60 nm direct (+5%).', $result['route'][0]);
        $this->assertSame('Used 20.0 gal of fuel against 30.0 gal planned.', $result['route'][1]);
    }

    public function test_route_reports_furthest_deviation_side_and_highest_altitude(): void
    {
        // Heading north, east of the line is to the right.
        $logs = collect([
            $this->log(-9.8, 147, 3000),
            $this->log(-9.5, 147.1, 8500),
            $this->log(-9.2, 147, 4000),
        ]);

        $route = $this->describe->execute($this->pirep(), $logs)['route'];

        $this->assertContains('Strayed up to 6 nm right of the direct line.', $route);
        $this->assertContains('Highest altitude 8,500 ft.', $route);
    }

    public function test_landing_describes_approach_touchdown_and_unusual_bank(): void
    {
        $logs = collect([
            $this->log(-9.04, 147, 900, -400),
            $this->log(-9.03, 147, 700, -500),
            $this->log(-9.01, 147, 300, -1200),
            // Rolling out and taxiing: not part of the approach.
            $this->log(-9.0, 147, 0, -5, 30),
        ]);

        $landing = $this->describe->execute(
            $this->pirep(['landing_rate' => -1845, 'landing_pitch' => 16.5, 'landing_bank' => 62.8, 'landing_lat' => -9.05]),
            $logs
        )['landing'];

        $this->assertSame([
            'On the last 3 nm the descent averaged 700 fpm, steepest 1,200 fpm, steep for a final approach.',
            'Hard touchdown at 1,845 fpm.',
            'Touched down 16.5° nose down; a flare that raises the nose spares the gear.',
            'A bank of 62.8° is unusual at touchdown; it may be a tracker reading.',
            'Touched down 3.0 nm from BBBB.',
        ], $landing);
    }

    public function test_a_manual_pirep_with_no_logs_or_landing_says_little(): void
    {
        $result = $this->describe->execute(
            $this->pirep(['landing_rate' => 0, 'landing_bank' => null, 'landing_lat' => null, 'landing_lon' => null]),
            collect()
        );

        $this->assertSame([], $result['landing']);
    }
}
