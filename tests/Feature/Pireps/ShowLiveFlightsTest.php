<?php

namespace Tests\Feature\Pireps;

use App\Models\Airport;
use App\Models\Contract;
use App\Models\Enums\CargoType;
use App\Models\Enums\PirepState;
use App\Models\Enums\PirepStatus;
use App\Models\FlightLog;
use App\Models\Pirep;
use App\Models\PirepCargo;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShowLiveFlightsTest extends TestCase
{
    use RefreshDatabase;

    protected User $viewer;

    protected Airport $departure;

    protected Airport $arrival;

    protected function setUp(): void
    {
        parent::setUp();
        $this->viewer = User::factory()->create();
        $this->departure = Airport::factory()->create(['identifier' => 'AYPY', 'name' => 'Port Moresby', 'lat' => -10, 'lon' => 147]);
        $this->arrival = Airport::factory()->create(['identifier' => 'AYMH', 'name' => 'Mount Hagen', 'lat' => -9, 'lon' => 147]);
    }

    public function test_shows_a_flight_in_progress_with_progress_cargo_and_trail(): void
    {
        $pilot = User::factory()->create(['name' => 'Sam Salty']);
        $pirep = Pirep::factory()->create([
            'state' => PirepState::IN_PROGRESS,
            'status' => PirepStatus::CRUISE,
            'user_id' => $pilot->id,
            'departure_airport_id' => $this->departure->id,
            'arrival_airport_id' => $this->arrival->id,
            'current_lat' => -9.5,
            'current_lon' => 147,
            'current_heading' => 360,
            'current_altitude' => 9500,
            'block_off_time' => now()->subHour(),
            'tour_id' => null,
        ]);
        FlightLog::factory()->create(['pirep_id' => $pirep->id, 'lat' => -10, 'lon' => 147]);
        FlightLog::factory()->create(['pirep_id' => $pirep->id, 'lat' => -9.5, 'lon' => 147, 'ground_speed' => 120, 'vs' => 800]);
        $contract = Contract::factory()->create([
            'cargo' => 'Medical supplies',
            'cargo_type' => CargoType::Cargo,
            'cargo_qty' => 1450,
            'dep_airport_id' => $this->departure->id,
            'arr_airport_id' => $this->arrival->id,
        ]);
        $link = new PirepCargo();
        $link->pirep_id = $pirep->id;
        $link->contract_cargo_id = $contract->id;
        $link->save();

        $this->actingAs($this->viewer)
            ->get('/live-flights')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Flights/LiveFlights')
                ->has('updatedAt')
                ->has('flights', 1)
                ->where('flights.0.callsign', $pilot->pilot_id)
                ->where('flights.0.pilot', $pilot->private_name)
                ->where('flights.0.phase', 'climb')
                ->where('flights.0.departure.icao', 'AYPY')
                ->where('flights.0.arrival.name', 'Mount Hagen')
                ->where('flights.0.altitudeFt', 9500)
                ->where('flights.0.groundSpeedKts', 120)
                ->where('flights.0.flownNm', 30)
                ->where('flights.0.toGoNm', 30)
                ->where('flights.0.cargo.weightLb', 1450)
                ->where('flights.0.cargo.items.0.name', 'Medical supplies')
                ->where('flights.0.cargo.items.0.from', 'AYPY')
                ->has('flights.0.trail', 2)
                ->where('flights.0.isTour', false));
    }

    public function test_dispatched_flight_is_placed_at_its_departure_airport(): void
    {
        Pirep::factory()->create([
            'state' => PirepState::DISPATCH,
            'departure_airport_id' => $this->departure->id,
            'arrival_airport_id' => $this->arrival->id,
        ]);

        $this->actingAs($this->viewer)
            ->get('/live-flights')
            ->assertInertia(fn (Assert $page) => $page
                ->where('flights.0.phase', 'dispatched')
                ->where('flights.0.position.lat', -10)
                ->where('flights.0.position.heading', null)
                ->where('flights.0.altitudeFt', null)
                ->where('flights.0.progress', 0));
    }

    public function test_rental_flights_show_the_rental_aircraft(): void
    {
        $pilot = User::factory()->create();
        $rental = Rental::factory()->create(['user_id' => $pilot->id, 'registration' => 'P2-BDT']);
        Pirep::factory()->create([
            'state' => PirepState::IN_PROGRESS,
            'is_rental' => true,
            'aircraft_id' => $rental->id,
            'user_id' => $pilot->id,
            'departure_airport_id' => $this->departure->id,
            'arrival_airport_id' => $this->arrival->id,
        ]);

        $this->actingAs($this->viewer)
            ->get('/live-flights')
            ->assertInertia(fn (Assert $page) => $page
                ->where('flights.0.aircraft.registration', 'P2-BDT'));
    }

    public function test_finished_flights_are_not_shown(): void
    {
        Pirep::factory()->create([
            'state' => PirepState::ACCEPTED,
            'departure_airport_id' => $this->departure->id,
            'arrival_airport_id' => $this->arrival->id,
        ]);

        $this->actingAs($this->viewer)
            ->get('/live-flights')
            ->assertInertia(fn (Assert $page) => $page->has('flights', 0));
    }
}
