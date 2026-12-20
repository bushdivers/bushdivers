<?php

namespace Tests\Feature\Crew;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Enums\PirepState;
use App\Models\Enums\TransactionTypes;
use App\Models\Fleet;
use App\Models\Pirep;
use App\Models\Rental;
use App\Models\User;
use App\Services\Weather\GetMetarForAirport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery\MockInterface;
use Tests\TestCase;

class ShowDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Airport $airport;

    protected function setUp(): void
    {
        parent::setUp();
        $this->airport = Airport::factory()->create(['identifier' => 'PATK', 'is_hub' => true]);
        $this->user = User::factory()->create(['current_airport_id' => $this->airport->id]);
    }

    public function test_lists_aircraft_available_at_the_pilots_airport(): void
    {
        $fleet = Fleet::factory()->create(['name' => 'Beaver', 'rental_cost' => 310]);
        Aircraft::factory()->create([
            'registration' => 'N47BV',
            'fleet_id' => $fleet->id,
            'owner_id' => 0,
            'current_airport_id' => $this->airport->id,
        ]);
        Aircraft::factory()->create([
            'registration' => 'N185TP',
            'owner_id' => $this->user->id,
            'current_airport_id' => $this->airport->id,
        ]);
        Rental::factory()->create([
            'registration' => 'N3PC',
            'fleet_id' => $fleet->id,
            'user_id' => $this->user->id,
            'current_airport_id' => $this->airport->id,
        ]);
        // Elsewhere: not listed.
        Aircraft::factory()->create(['registration' => 'N999XX', 'owner_id' => 0]);

        $this->actingAs($this->user)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Crew/Dashboard')
                ->has('nearbyAircraft', 3)
                ->where('nearbyAircraftTotal', 3)
                ->where('nearbyAircraft.0.registration', 'N47BV')
                ->where('nearbyAircraft.0.type', 'Beaver')
                ->where('nearbyAircraft.0.source', 'fleet')
                ->where('nearbyAircraft.0.rentalCostPerHour', null)
                ->where('nearbyAircraft.1.source', 'owned')
                ->where('nearbyAircraft.2.registration', 'N3PC')
                ->where('nearbyAircraft.2.source', 'rental')
                ->where('nearbyAircraft.2.rentalCostPerHour', 310));
    }

    public function test_shows_three_aircraft_but_counts_them_all(): void
    {
        Aircraft::factory()->count(5)->create([
            'owner_id' => 0,
            'current_airport_id' => $this->airport->id,
        ]);

        $this->actingAs($this->user)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->has('nearbyAircraft', 3)
                ->where('nearbyAircraftTotal', 5));
    }

    public function test_lists_recent_accepted_flights_with_the_pilots_net_total(): void
    {
        $departure = Airport::factory()->create(['identifier' => 'PAMR']);
        $older = Pirep::factory()->create([
            'user_id' => $this->user->id,
            'state' => PirepState::ACCEPTED,
            'departure_airport_id' => $departure->id,
            'arrival_airport_id' => $this->airport->id,
            'submitted_at' => now()->subDays(2),
        ]);
        $latest = Pirep::factory()->create([
            'user_id' => $this->user->id,
            'state' => PirepState::ACCEPTED,
            'departure_airport_id' => $this->airport->id,
            'arrival_airport_id' => $departure->id,
            'submitted_at' => now()->subDay(),
        ]);
        Pirep::factory()->create([
            'user_id' => $this->user->id,
            'state' => PirepState::IN_PROGRESS,
            'submitted_at' => now(),
        ]);

        $this->addTransaction($latest->id, TransactionTypes::FlightPay, 2140);
        $this->addTransaction($latest->id, TransactionTypes::FlightFeesLanding, -40);
        $this->addTransaction($older->id, TransactionTypes::FlightPay, 1380);

        $this->actingAs($this->user)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->has('recentFlights', 2)
                ->where('recentFlights.0.departure', 'PATK')
                ->where('recentFlights.0.arrival', 'PAMR')
                ->where('recentFlights.0.pilotTotal', 2100)
                ->where('recentFlights.1.pilotTotal', 1380));
    }

    public function test_weather_is_deferred_and_summarised(): void
    {
        $this->mock(GetMetarForAirport::class, function (MockInterface $mock) {
            $mock->shouldReceive('getPrimaryMetar')->once()->andReturn([
                'icao' => 'PATK',
                'flight_category' => 'VFR',
                'wind' => ['degrees' => 240, 'direction' => 'WSW', 'speed_kts' => 18, 'speed_mph' => 21, 'gust_kts' => 27],
            ]);
        });

        $this->actingAs($this->user)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->missing('weather')
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->where('weather.station', 'PATK')
                    ->where('weather.flightCategory', 'VFR')
                    ->where('weather.windDegrees', 240)
                    ->where('weather.windKts', 18)
                    ->where('weather.gustKts', 27)));
    }

    protected function addTransaction(string $pirepId, int $type, float $total): void
    {
        DB::table('user_accounts')->insert([
            'user_id' => $this->user->id,
            'type' => $type,
            'total' => $total,
            'flight_id' => $pirepId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
