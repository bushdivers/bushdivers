<?php

namespace Tests\Feature\Crew;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Enums\PirepState;
use App\Models\Enums\TransactionTypes;
use App\Models\Fleet;
use App\Models\Loan;
use App\Models\Pirep;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShowUserFinancesTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 12:00:00');
        $this->user = User::factory()->create(['rank_id' => 1]);
    }

    protected function add(int $type, float $total, string $at, ?string $flightId = null): void
    {
        DB::table('user_accounts')->insert([
            'user_id' => $this->user->id, 'type' => $type, 'total' => $total,
            'flight_id' => $flightId, 'created_at' => $at, 'updated_at' => $at,
        ]);
    }

    public function test_shows_balance_credit_and_net_worth(): void
    {
        $this->add(TransactionTypes::Bonus, 1000, '2026-10-01 10:00:00');
        $this->add(TransactionTypes::FlightPay, 500, '2026-12-10 10:00:00');
        $fleet = Fleet::factory()->create(['used_high_price' => 40000, 'tbo_mins' => 1000]);
        Aircraft::factory()->create(['owner_id' => $this->user->id, 'fleet_id' => $fleet->id]);
        Loan::factory()->for($this->user)->create(['total_remaining' => 2000, 'monthly_payment' => 100]);

        $this->actingAs($this->user)->get('/my-finances')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Crew/MyFinances')
                ->where('summary.balance', 1500)
                ->where('summary.change30Days', 500)
                ->where('summary.netWorth', 39500) // 1,500 + 40,000 − 2,000
                ->where('credit.limit', 20000)      // 10,000 + 25% of 40,000
                ->where('credit.owed', 2000)
                ->where('credit.available', 18000)
                ->where('loan.owed', 2000)
                ->where('loan.autoPay', true)
                ->where('loan.paidOffBy', '2028-08-01T00:00:00+00:00') // 20 payments from 1 Jan 2027
                ->where('comingUp.0.title', 'Loan payment')
                ->where('comingUp.0.amount', 100)
                ->missing('history')
                ->missing('month'));
    }

    public function test_without_a_loan_the_loan_is_null(): void
    {
        $this->actingAs($this->user)->get('/my-finances')
            ->assertInertia(fn (Assert $page) => $page
                ->where('loan', null)
                ->where('credit.available', 10000)
                ->has('comingUp', 0));
    }

    public function test_lists_transactions_newest_first_with_running_balance_and_flight(): void
    {
        $from = Airport::factory()->create(['identifier' => 'AYPY']);
        $to = Airport::factory()->create(['identifier' => 'AYHG']);
        $aircraft = Aircraft::factory()->create(['registration' => 'P2-BDB']);
        $pirep = Pirep::factory()->create([
            'user_id' => $this->user->id, 'aircraft_id' => $aircraft->id, 'is_rental' => false,
            'departure_airport_id' => $from->id, 'arrival_airport_id' => $to->id, 'state' => PirepState::ACCEPTED,
        ]);
        $this->add(TransactionTypes::Bonus, 200, '2026-12-01 10:00:00');
        $this->add(TransactionTypes::FlightPay, 1506, '2026-12-14 10:00:00', $pirep->id);
        $this->add(TransactionTypes::FlightFeesFuel, -123.3, '2026-12-14 10:00:00', $pirep->id);
        $this->add(TransactionTypes::Loan, -250, '2026-12-14 11:00:00');

        $this->actingAs($this->user)->get('/my-finances')
            ->assertInertia(fn (Assert $page) => $page
                ->where('transactionCount', 4)
                ->has('transactions.data', 4)
                ->where('transactions.data.0.label', 'Loan repayment')
                ->where('transactions.data.0.category', 'loan')
                ->where('transactions.data.0.balance', 1332.7)
                ->where('transactions.data.1.label', 'Fuel')
                ->where('transactions.data.1.balance', 1582.7)
                ->where('transactions.data.1.flight.from', 'AYPY')
                ->where('transactions.data.1.flight.to', 'AYHG')
                ->where('transactions.data.1.flight.registration', 'P2-BDB')
                ->where('transactions.data.1.flight.inLogbook', true)
                ->where('transactions.data.3.flight', null)
                ->where('transactions.data.3.balance', 200));
    }

    public function test_filters_keep_the_running_balance_of_the_whole_ledger(): void
    {
        $this->add(TransactionTypes::Bonus, 200, '2026-12-01 10:00:00');
        $this->add(TransactionTypes::FlightFeesLanding, -45, '2026-12-02 10:00:00');
        $this->add(TransactionTypes::LoanInterest, -10, '2026-12-03 10:00:00');

        $this->actingAs($this->user)->get('/my-finances?filter=costs')
            ->assertInertia(fn (Assert $page) => $page
                ->where('filter', 'costs')
                ->where('transactionCount', 2)
                ->where('transactions.data.1.label', 'Landing fee')
                ->where('transactions.data.1.balance', 155));

        $this->actingAs($this->user)->get('/my-finances?filter=loan')
            ->assertInertia(fn (Assert $page) => $page
                ->where('transactionCount', 1)
                ->where('transactions.data.0.label', 'Loan interest'));

        $this->actingAs($this->user)->get('/my-finances?filter=nonsense')
            ->assertInertia(fn (Assert $page) => $page->where('filter', 'all'));
    }

    public function test_only_shows_the_pilots_own_transactions(): void
    {
        DB::table('user_accounts')->insert(['user_id' => User::factory()->create()->id, 'type' => TransactionTypes::Bonus, 'total' => 99]);

        $this->actingAs($this->user)->get('/my-finances')
            ->assertInertia(fn (Assert $page) => $page->where('transactionCount', 0));
    }

    public function test_deferred_history_and_month_breakdown(): void
    {
        $aircraft = Aircraft::factory()->create(['registration' => 'P2-DRN']);
        $pirep = Pirep::factory()->create(['user_id' => $this->user->id, 'aircraft_id' => $aircraft->id, 'is_rental' => false]);
        $this->add(TransactionTypes::Bonus, 1000, '2026-11-20 10:00:00');
        $this->add(TransactionTypes::FlightPay, 800, '2026-12-14 10:00:00', $pirep->id);
        $this->add(TransactionTypes::FlightFeesFuel, -300, '2026-12-14 10:00:00', $pirep->id);
        $this->add(TransactionTypes::FlightFeesLanding, -45, '2026-12-14 10:00:00', $pirep->id);

        $this->actingAs($this->user)->get('/my-finances')
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps('charts', fn (Assert $reload) => $reload
                    ->has('history', 365)
                    ->where('history.364.date', '2026-12-15')
                    ->where('history.364.balance', 1455)
                    ->where('history.363.balance', 1455)
                    ->where('history.362.balance', 1000)
                    ->where('month.in', 800)
                    ->where('month.out', -345)
                    ->where('month.net', 455)
                    ->where('month.categories.0', ['category' => 'contract', 'total' => 800])
                    ->where('month.categories.1', ['category' => 'fuel', 'total' => -300])
                    ->where('month.categories.2', ['category' => 'fees', 'total' => -45])
                    ->where('month.bestEarner', ['registration' => 'P2-DRN', 'total' => 455])));
    }

    public function test_coming_up_lists_rentals_and_inspections_soonest_first(): void
    {
        $fleet = Fleet::factory()->create(['rental_cost' => 100]);
        $hub = Airport::factory()->create(['identifier' => 'AYPY']);
        Rental::factory()->create([
            'registration' => 'P2-KAL', 'fleet_id' => $fleet->id, 'user_id' => $this->user->id, 'is_active' => true,
            'current_airport_id' => $hub->id, 'rental_airport_id' => $hub->id,
            'started_at' => '2026-12-14 10:00:00', 'return_by' => '2026-12-17 10:00:00',
        ]);
        Aircraft::factory()->create(['registration' => 'P2-BDB', 'owner_id' => $this->user->id, 'last_inspected_at' => '2025-12-23 10:00:00']);

        $this->actingAs($this->user)->get('/my-finances')
            ->assertInertia(fn (Assert $page) => $page
                ->has('comingUp', 2)
                ->where('comingUp.0.title', 'Return P2-KAL rental')
                ->where('comingUp.0.amount', 200) // minimum charge, nothing flown
                ->where('comingUp.0.estimate', true)
                ->where('comingUp.1.title', 'P2-BDB annual inspection'));
    }
}
