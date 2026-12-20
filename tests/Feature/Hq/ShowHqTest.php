<?php

namespace Tests\Feature\Hq;

use App\Models\Aircraft;
use App\Models\AircraftEngine;
use App\Models\Airport;
use App\Models\Contract;
use App\Models\Enums\AirlineTransactionTypes;
use App\Models\Enums\PirepState;
use App\Models\Fleet;
use App\Models\Pirep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShowHqTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Airport $hub;
    protected Aircraft $aircraft;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 12:00:00');
        $this->hub = Airport::factory()->create([
            'identifier' => 'AYPY', 'is_hub' => true, 'country' => 'Papua New Guinea',
            'longest_runway_length' => 9022, 'longest_runway_surface' => 'A', 'has_avgas' => true, 'has_jetfuel' => false,
        ]);
        $this->user = User::factory()->create(['current_airport_id' => $this->hub->id]);
        $fleet = Fleet::factory()->create(['manufacturer' => 'Cessna', 'name' => 'Grand Caravan', 'used_high_price' => 900000, 'tbo_mins' => 120000]);
        $this->aircraft = Aircraft::factory()->atAirport($this->hub)->create([
            'registration' => 'P2-BDA', 'fleet_id' => $fleet->id, 'owner_id' => 0, 'wear' => 100, 'last_inspected_at' => now(), 'flight_time_mins' => 600,
        ]);
        AircraftEngine::factory()->create(['aircraft_id' => $this->aircraft->id, 'wear' => 100, 'mins_since_100hr' => 0, 'mins_since_tbo' => 0]);
    }

    protected function add(int $type, float $total, string $at): void
    {
        DB::table('account_ledgers')->insert(['transaction_type' => $type, 'total' => $total, 'created_at' => $at, 'updated_at' => $at]);
    }

    public function test_overview_shows_money_fleet_hubs_and_pilots(): void
    {
        $this->add(AirlineTransactionTypes::GeneralIncome, 10000, '2026-10-01 10:00:00');
        $this->add(AirlineTransactionTypes::ContractIncome, 500, '2026-12-05 10:00:00');
        Pirep::factory()->count(2)->create(['aircraft_id' => $this->aircraft->id, 'user_id' => $this->user->id, 'state' => PirepState::ACCEPTED, 'submitted_at' => now()->subDays(3)]);
        Pirep::factory()->create(['aircraft_id' => $this->aircraft->id, 'state' => PirepState::ACCEPTED, 'submitted_at' => now()->subDays(40)]);

        $this->actingAs($this->user)->get('/bushdivers-hq')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Hq/Overview')
                ->where('counts.fleet', 1)
                ->where('counts.hubs', 1)
                ->where('summary.balance', 10500)
                ->where('summary.changeThisMonth', 500)
                ->where('summary.available', 1)
                ->where('summary.countries', ['Papua New Guinea'])
                ->where('summary.activePilots', 1)
                ->where('summary.flights', 2)
                ->where('fleet.0.registration', 'P2-BDA')
                ->where('fleet.0.status', 'available')
                ->where('hubs.0.icao', 'AYPY')
                ->where('hubs.0.aircraft', 1)
                ->missing('months')
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->has('months', 12)
                    ->where('months.11.month', '2026-12')
                    ->where('months.11.income', 500)
                    ->where('months.11.balance', 10500)));
    }

    public function test_fleet_lists_company_aircraft(): void
    {
        $this->actingAs($this->user)->get('/bushdivers-hq/fleet')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Hq/Fleet')
                ->has('aircraft', 1)
                ->where('aircraft.0.registration', 'P2-BDA')
                ->where('aircraft.0.name', 'Cessna Grand Caravan')
                ->where('aircraft.0.hub', 'AYPY')
                ->where('aircraft.0.airframeMins', 600)
                ->where('aircraft.0.nextCheckMins', 6000)
                ->where('aircraft.0.canFly', true));
    }

    public function test_hubs_show_runway_fuel_based_aircraft_and_open_contracts(): void
    {
        Contract::factory()->create(['dep_airport_id' => $this->hub->id, 'current_airport_id' => $this->hub->id, 'is_available' => true, 'expires_at' => now()->addDay()]);
        Contract::factory()->create(['dep_airport_id' => $this->hub->id, 'current_airport_id' => $this->hub->id, 'is_available' => false, 'expires_at' => now()->addDay()]);

        $this->actingAs($this->user)->get('/bushdivers-hq/hubs')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Hq/Hubs')
                ->where('hubs.0.icao', 'AYPY')
                ->where('hubs.0.runway', ['length' => 9022, 'surface' => 'Asphalt'])
                ->where('hubs.0.avgas', true)
                ->where('hubs.0.jetFuel', false)
                ->where('hubs.0.aircraft', 1)
                ->where('hubs.0.onGround', 1)
                ->where('hubs.0.types', ['Cessna Grand Caravan'])
                ->where('hubs.0.openContracts', 1)
                ->missing('weather'));
    }

    public function test_finances_show_summary_health_costs_and_transactions(): void
    {
        $this->add(AirlineTransactionTypes::GeneralIncome, 10000, '2026-10-01 10:00:00');
        $this->add(AirlineTransactionTypes::FuelFees, -1000, '2026-11-02 10:00:00');
        $this->add(AirlineTransactionTypes::ContractIncome, 1500, '2026-11-03 10:00:00');
        $this->add(AirlineTransactionTypes::LandingFees, -40, '2026-12-03 10:00:00');

        $this->actingAs($this->user)->get('/bushdivers-hq/finances')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Hq/Finances')
                ->where('summary.balance', 10460)
                ->where('summary.changeThisMonth', -40)
                ->where('summary.fleetValue', 900000)
                ->where('summary.fleetCount', 1)
                ->has('summary.fixedCosts')
                ->where('transactionCount', 4)
                ->where('transactions.data.0.label', 'Landing fee')
                ->where('transactions.data.0.balance', 10460)
                ->missing('health')
                ->loadDeferredProps('charts', fn (Assert $reload) => $reload
                    ->where('health.status', 'healthy') // 10,460 covers 10.5 months of 1,000; November made 500
                    ->where('health.monthsCovered', 10.5)
                    ->where('costs', [['category' => 'fees', 'total' => 40]])
                    ->has('months', 12)));
    }

    public function test_old_finances_address_redirects_to_the_finances_tab(): void
    {
        $this->actingAs($this->user)->get('/finances')->assertRedirect('/bushdivers-hq/finances');
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        $this->get('/bushdivers-hq')->assertRedirect();
    }
}
