<?php

namespace Tests\Feature\Pireps;

use App\Models\AccountLedger;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Contract;
use App\Models\Enums\AirlineTransactionTypes;
use App\Models\Enums\CargoType;
use App\Models\Enums\PirepState;
use App\Models\Enums\TransactionTypes;
use App\Models\Fleet;
use App\Models\FlightLog;
use App\Models\Pirep;
use App\Models\PirepCargo;
use App\Models\Point;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShowPirepTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Pirep $pirep;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $departure = Airport::factory()->create(['identifier' => 'AYMR', 'name' => 'Moro', 'lat' => -10, 'lon' => 147]);
        $arrival = Airport::factory()->create(['identifier' => 'WX53', 'name' => 'Bugalaga', 'lat' => -9, 'lon' => 147]);
        $fleet = Fleet::factory()->create(['manufacturer' => 'Piper', 'name' => 'Aerostar 600']);
        $aircraft = Aircraft::factory()->create(['registration' => 'G-RUSS', 'fleet_id' => $fleet->id, 'owner_id' => 0]);

        $this->pirep = Pirep::factory()->complete()->create([
            'user_id' => $this->user->id,
            'aircraft_id' => $aircraft->id,
            'departure_airport_id' => $departure->id,
            'arrival_airport_id' => $arrival->id,
            'distance' => 63,
            'fuel_used' => 60.5,
            'flight_time' => 157,
            'score' => 23,
            'landing_rate' => 1845,
            'landing_pitch' => -6,
            'landing_bank' => 62.8,
            'landing_lat' => -9,
            'landing_lon' => 147,
            'tour_id' => null,
            'submitted_at' => now(),
        ]);
    }

    public function test_shows_the_flight_with_landing_narrative_cargo_points_and_money(): void
    {
        FlightLog::factory()->create(['pirep_id' => $this->pirep->id, 'lat' => -10, 'lon' => 147]);
        FlightLog::factory()->create(['pirep_id' => $this->pirep->id, 'lat' => -9.5, 'lon' => 147]);
        $contract = Contract::factory()->create([
            'cargo' => 'Medical supplies',
            'cargo_type' => CargoType::Cargo,
            'cargo_qty' => 450,
            'contract_value' => 1876,
        ]);
        PirepCargo::factory()->create(['pirep_id' => $this->pirep->id, 'contract_cargo_id' => $contract->id]);
        Point::forceCreate(['pirep_id' => $this->pirep->id, 'type_name' => 'Flight completed', 'points' => 5]);
        Point::forceCreate(['pirep_id' => $this->pirep->id, 'type_name' => 'Nothing', 'points' => 0]);
        DB::table('user_accounts')->insert([
            'user_id' => $this->user->id, 'flight_id' => $this->pirep->id,
            'type' => TransactionTypes::FlightPay, 'total' => 1313.20,
        ]);
        AccountLedger::factory()->create([
            'pirep_id' => $this->pirep->id,
            'transaction_type' => AirlineTransactionTypes::ContractIncome,
            'total' => 1876,
        ]);

        $this->actingAs($this->user)->get("/logbook/{$this->pirep->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Crew/LogbookDetail')
                ->where('flight.departure.icao', 'AYMR')
                ->where('flight.arrival.icao', 'WX53')
                ->where('flight.arrival.identifier', 'WX53')
                ->has('flight.departure.longest_runway_length')
                ->where('flight.aircraft.registration', 'G-RUSS')
                ->where('flight.aircraft.type', 'Piper Aerostar 600')
                ->where('flight.aircraft.source', 'fleet')
                ->where('flight.inReview', false)
                ->where('flight.landing.band', 'Hard')
                ->where('flight.landing.unusualBank', true)
                ->has('track', 2)
                ->where('track.1', [147, -9.5])
                ->where('narrative.landing.0', 'Hard touchdown at 1,845 fpm.')
                ->where('cargo.0.cargo', 'Medical supplies')
                ->has('points', 1)
                ->where('points.0.label', 'Flight completed')
                ->where('pilotLines.0.label', 'Flight pay')
                ->where('pilotTotal', 1313.2)
                ->where('companyLines.0.label', 'Contract income')
                ->where('companyTotal', 1876));
    }

    public function test_a_rental_flight_names_the_rental(): void
    {
        $rental = Rental::factory()->create(['registration' => 'N3PC', 'user_id' => $this->user->id]);
        $this->pirep->forceFill(['is_rental' => true, 'aircraft_id' => $rental->id])->save();

        $this->actingAs($this->user)->get("/logbook/{$this->pirep->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('flight.aircraft.registration', 'N3PC')
                ->where('flight.aircraft.source', 'rental')
                ->where('flight.aircraft.id', null));
    }

    public function test_a_manual_pirep_has_no_landing(): void
    {
        $this->pirep->forceFill(['landing_rate' => 0, 'is_manual' => true])->save();

        $this->actingAs($this->user)->get("/logbook/{$this->pirep->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('flight.landing', null)
                ->where('flight.isManual', true));
    }

    public function test_another_pilots_flight_is_not_found(): void
    {
        $other = User::factory()->create(['is_admin' => true]);

        $this->actingAs($other)->get("/logbook/{$this->pirep->id}")->assertNotFound();
    }

    public function test_a_missing_or_unfinished_flight_is_not_found(): void
    {
        $this->actingAs($this->user)->get('/logbook/not-a-flight')->assertNotFound();

        $this->pirep->forceFill(['state' => PirepState::IN_PROGRESS])->save();
        $this->actingAs($this->user)->get("/logbook/{$this->pirep->id}")->assertNotFound();
    }
}
