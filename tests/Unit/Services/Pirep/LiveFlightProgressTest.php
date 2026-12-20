<?php

namespace Tests\Unit\Services\Pirep;

use App\Models\Airport;
use App\Models\Enums\PirepState;
use App\Models\Enums\PirepStatus;
use App\Services\Pireps\LiveFlightProgress;
use Carbon\Carbon;
use Location\Coordinate;
use Tests\TestCase;

class LiveFlightProgressTest extends TestCase
{
    protected LiveFlightProgress $progress;

    protected Airport $departure;

    protected Airport $arrival;

    protected Carbon $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->progress = new LiveFlightProgress();
        // Due north, 60 nm apart (one degree of latitude).
        $this->departure = Airport::factory()->make(['identifier' => 'AAAA', 'lat' => -10, 'lon' => 147]);
        $this->arrival = Airport::factory()->make(['identifier' => 'BBBB', 'lat' => -9, 'lon' => 147]);
        $this->now = Carbon::parse('2026-12-14 13:00:00', 'UTC');
    }

    private function calc(int $state, int $status, ?Coordinate $position, ?float $vs = 0, ?float $gs = 120): array
    {
        return $this->progress->execute($state, $status, $this->departure, $this->arrival, $position, $vs, $gs, $this->now);
    }

    public function test_dispatched_flight_sits_at_departure_with_no_progress(): void
    {
        $result = $this->calc(PirepState::DISPATCH, PirepStatus::PREFLIGHT, null);

        $this->assertSame('dispatched', $result['phase']);
        $this->assertEquals(0, $result['flownNm']);
        $this->assertEquals(60, $result['toGoNm']);
        $this->assertEquals(0, $result['progress']);
        $this->assertNull($result['etaAt']);
    }

    public function test_halfway_flight_reports_distance_progress_and_eta(): void
    {
        $result = $this->calc(PirepState::IN_PROGRESS, PirepStatus::CRUISE, new Coordinate(-9.5, 147), 0, 120);

        $this->assertSame('cruise', $result['phase']);
        $this->assertEquals(30, $result['flownNm']);
        $this->assertEquals(30, $result['toGoNm']);
        $this->assertEqualsWithDelta(0.5, $result['progress'], 0.01);
        // 30 nm at 120 kt is 15 minutes.
        $this->assertSame('2026-12-14 13:15:00', $result['etaAt']->format('Y-m-d H:i:s'));
    }

    public function test_airborne_phase_follows_vertical_speed(): void
    {
        $here = new Coordinate(-9.5, 147);

        $this->assertSame('climb', $this->calc(PirepState::IN_PROGRESS, PirepStatus::DEPARTED, $here, 800)['phase']);
        $this->assertSame('cruise', $this->calc(PirepState::IN_PROGRESS, PirepStatus::DEPARTED, $here, 200)['phase']);
        $this->assertSame('descent', $this->calc(PirepState::IN_PROGRESS, PirepStatus::CRUISE, $here, -600)['phase']);
        $this->assertSame('cruise', $this->calc(PirepState::IN_PROGRESS, PirepStatus::CRUISE, $here, null)['phase']);
    }

    public function test_ground_phases(): void
    {
        $here = new Coordinate(-10, 147);

        $this->assertSame('boarding', $this->calc(PirepState::IN_PROGRESS, PirepStatus::PREFLIGHT, $here)['phase']);
        $this->assertSame('boarding', $this->calc(PirepState::IN_PROGRESS, PirepStatus::BOARDING, $here)['phase']);

        $landed = $this->calc(PirepState::IN_PROGRESS, PirepStatus::LANDED, new Coordinate(-9, 147));
        $this->assertSame('landed', $landed['phase']);
        $this->assertEquals(1, $landed['progress']);
        $this->assertNull($landed['etaAt']);
    }

    public function test_no_eta_when_too_slow(): void
    {
        $result = $this->calc(PirepState::IN_PROGRESS, PirepStatus::CRUISE, new Coordinate(-9.5, 147), 0, 10);

        $this->assertNull($result['etaAt']);
    }
}
