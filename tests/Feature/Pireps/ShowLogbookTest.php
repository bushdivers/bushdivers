<?php

namespace Tests\Feature\Pireps;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Enums\PirepState;
use App\Models\Enums\TransactionTypes;
use App\Models\FlightLog;
use App\Models\Pirep;
use App\Models\Rental;
use App\Models\Tour;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShowLogbookTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Airport $moro;

    protected Airport $jacksons;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2025-07-15 12:00:00');
        $this->user = User::factory()->create(['points' => 987]);
        $this->moro = Airport::factory()->create(['identifier' => 'AYMR', 'name' => 'Moro']);
        $this->jacksons = Airport::factory()->create(['identifier' => 'AYPY', 'name' => 'Jacksons']);
    }

    private function flight(array $attributes = []): Pirep
    {
        return Pirep::factory()->create(array_merge([
            'user_id' => $this->user->id,
            'state' => PirepState::ACCEPTED,
            'departure_airport_id' => $this->moro->id,
            'arrival_airport_id' => $this->jacksons->id,
            'flight_time' => 30,
            'distance' => 40,
            'tour_id' => null,
            'submitted_at' => '2025-07-02 10:00:00',
        ], $attributes));
    }

    private function pay(Pirep $pirep, float $total): void
    {
        DB::table('user_accounts')->insert([
            'user_id' => $this->user->id, 'flight_id' => $pirep->id,
            'type' => TransactionTypes::FlightPay, 'total' => $total,
        ]);
    }

    public function test_lists_flights_newest_first_with_pay_landing_and_month_totals(): void
    {
        $aircraft = Aircraft::factory()->create(['registration' => 'P2-DRN']);
        $latest = $this->flight(['aircraft_id' => $aircraft->id, 'landing_rate' => 455, 'score' => 5]);
        $this->pay($latest, 300);
        $older = $this->flight(['submitted_at' => '2025-06-26 10:00:00', 'flight_time' => 29, 'state' => PirepState::REVIEW]);
        $this->pay($older, 410);
        // Not shown: another pilot's flight and one still in progress.
        $this->flight(['user_id' => User::factory()->create()->id]);
        $this->flight(['state' => PirepState::IN_PROGRESS]);

        $this->actingAs($this->user)->get('/logbook')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Crew/Logbook')
                ->has('flights.data', 2)
                ->where('flights.data.0.id', $latest->id)
                ->where('flights.data.0.departure.icao', 'AYMR')
                ->where('flights.data.0.aircraft.registration', 'P2-DRN')
                ->where('flights.data.0.landingBand', 'Firm')
                ->where('flights.data.0.pay', 300)
                ->where('flights.data.1.landingRate', null)
                ->where('flights.data.1.inReview', true)
                ->where('months', [
                    ['month' => '2025-07', 'flights' => 1, 'minutes' => 30, 'pay' => 300],
                    ['month' => '2025-06', 'flights' => 1, 'minutes' => 29, 'pay' => 410],
                ])
                // In-review flights count towards the totals.
                ->where('stats.flights', 2)
                ->where('stats.flightsThisMonth', 1)
                ->where('stats.minutes', 59)
                ->where('stats.distance', 80)
                ->where('stats.points', 987));
    }

    public function test_pages_through_flights_twenty_at_a_time(): void
    {
        foreach (range(1, 25) as $i) {
            $this->flight(['submitted_at' => now()->subDays($i)]);
        }

        $this->actingAs($this->user)->get('/logbook')
            ->assertInertia(fn (Assert $page) => $page->has('flights.data', 20));

        $this->actingAs($this->user)->get('/logbook?page=2')
            ->assertInertia(fn (Assert $page) => $page->has('flights.data', 5));
    }

    public function test_searches_airports_and_registrations(): void
    {
        $other = Airport::factory()->create(['identifier' => 'KPBI', 'name' => 'Palm Beach Intl']);
        $byAirport = $this->flight(['departure_airport_id' => $other->id, 'arrival_airport_id' => $other->id]);
        $rental = Rental::factory()->create(['registration' => 'N208BD', 'user_id' => $this->user->id]);
        $byRental = $this->flight(['is_rental' => true, 'aircraft_id' => $rental->id]);
        $this->flight();

        $this->actingAs($this->user)->get('/logbook?search=palm')
            ->assertInertia(fn (Assert $page) => $page
                ->has('flights.data', 1)
                ->where('flights.data.0.id', $byAirport->id)
                ->where('filters.search', 'palm')
                ->has('months', 1));

        $this->actingAs($this->user)->get('/logbook?search=N208')
            ->assertInertia(fn (Assert $page) => $page
                ->has('flights.data', 1)
                ->where('flights.data.0.id', $byRental->id)
                ->where('flights.data.0.aircraft.registration', 'N208BD'));
    }

    public function test_tours_only_keeps_tour_flights(): void
    {
        $tour = Tour::factory()->create(['title' => 'Around The World']);
        $onTour = $this->flight(['tour_id' => $tour->id]);
        $this->flight();

        $this->actingAs($this->user)->get('/logbook?tours=1')
            ->assertInertia(fn (Assert $page) => $page
                ->has('flights.data', 1)
                ->where('flights.data.0.id', $onTour->id)
                ->where('flights.data.0.tour', 'Around The World')
                ->where('filters.tours', true)
                // Career totals ignore the filters.
                ->where('stats.flights', 2));
    }

    public function test_map_routes_count_each_airport_pair_either_way(): void
    {
        $this->moro->update(['lat' => -6.36, 'lon' => 143.23]);
        $this->flight();
        $this->flight(['departure_airport_id' => $this->jacksons->id, 'arrival_airport_id' => $this->moro->id]);
        $other = Airport::factory()->create(['identifier' => 'KAK']);
        $this->flight(['arrival_airport_id' => $other->id]);

        $this->actingAs($this->user)->get('/logbook')
            ->assertInertia(fn (Assert $page) => $page
                ->missing('routes')
                ->missing('selectedFlight')
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->has('routes', 2)
                    ->where('routes.0.flights', 2)
                    ->where('routes.0.from.icao', 'AYMR')
                    ->where('routes.0.from.lat', -6.36)
                    ->where('routes.0.to.icao', 'AYPY')
                    ->where('routes.1.flights', 1)));
    }

    public function test_map_routes_follow_the_filters(): void
    {
        $tour = Tour::factory()->create();
        $this->flight(['tour_id' => $tour->id]);
        $other = Airport::factory()->create(['identifier' => 'KAK']);
        $this->flight(['arrival_airport_id' => $other->id]);

        $this->actingAs($this->user)->get('/logbook?tours=1')
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->has('routes', 1)
                    ->where('routes.0.to.icao', 'AYPY')));
    }

    public function test_the_map_can_ask_for_one_flights_track(): void
    {
        $flight = $this->flight(['landing_rate' => 150, 'landing_lat' => -9.1, 'landing_lon' => 147.2]);
        FlightLog::factory()->create(['pirep_id' => $flight->id, 'lat' => -9.5, 'lon' => 147.1]);
        $someoneElses = $this->flight(['user_id' => User::factory()->create()->id]);

        $this->actingAs($this->user)->get("/logbook?flight={$flight->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->reloadOnly('selectedFlight', fn (Assert $reload) => $reload
                    ->where('selectedFlight.id', $flight->id)
                    ->where('selectedFlight.from.icao', 'AYMR')
                    ->where('selectedFlight.track', [[147.1, -9.5]])
                    ->where('selectedFlight.touchdown', [147.2, -9.1])));

        $this->actingAs($this->user)->get("/logbook?flight={$someoneElses->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->reloadOnly('selectedFlight', fn (Assert $reload) => $reload
                    ->where('selectedFlight', null)));
    }
}
