<?php

namespace Tests\Unit\Rentals;

use App\Models\Airport;
use App\Models\Enums\TransactionTypes;
use App\Models\Fleet;
use App\Models\Pirep;
use App\Models\Rental;
use App\Models\User;
use App\Services\Rentals\CalcRentalReturn;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CalcRentalReturnTest extends TestCase
{
    use RefreshDatabase;

    protected CalcRentalReturn $calc;
    protected User $user;
    protected Airport $home;
    protected Fleet $fleet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calc = $this->app->make(CalcRentalReturn::class);
        $this->user = User::factory()->create();
        $this->home = Airport::factory()->create(['identifier' => 'AYPY']);
        $this->fleet = Fleet::factory()->create(['rental_cost' => 360]);
    }

    private function rental(array $attrs = []): Rental
    {
        return Rental::factory()->create(array_merge([
            'user_id' => $this->user->id,
            'fleet_id' => $this->fleet->id,
            'current_airport_id' => $this->home->id,
            'rental_airport_id' => $this->home->id,
            'started_at' => Carbon::parse('2026-12-12 10:00'),
            'return_by' => Carbon::parse('2026-12-15 10:00'),
        ], $attrs));
    }

    private function charged(Rental $rental, float $amount): void
    {
        $pirep = Pirep::factory()->create(['user_id' => $this->user->id, 'aircraft_id' => $rental->id, 'is_rental' => true]);
        DB::table('user_accounts')->insert([
            'user_id' => $this->user->id,
            'type' => TransactionTypes::Rental,
            'total' => -$amount,
            'flight_id' => $pirep->id,
            'created_at' => Carbon::parse('2026-12-13'),
        ]);
    }

    public function test_tops_up_to_the_minimum_charge(): void
    {
        $rental = $this->rental();
        $this->charged($rental, 300);

        $result = $this->calc->execute($rental, Carbon::parse('2026-12-14'));

        $this->assertSame(300.0, $result['flown']);
        $this->assertSame(['minimum'], array_column($result['lines'], 'key'));
        $this->assertSame(420.0, $result['total']);
    }

    public function test_nothing_more_when_flown_past_the_minimum_on_time_at_home(): void
    {
        $rental = $this->rental();
        $this->charged($rental, 1440);

        $this->assertSame(0.0, $this->calc->execute($rental, Carbon::parse('2026-12-14'))['total']);
    }

    public function test_late_fee_per_started_day(): void
    {
        $rental = $this->rental();
        $this->charged($rental, 1440);

        $result = $this->calc->execute($rental, Carbon::parse('2026-12-16 11:00'));

        $this->assertSame('Late return (2 days)', $result['lines'][0]['label']);
        $this->assertSame(300.0, $result['total']);
    }

    public function test_drop_off_away_from_the_rental_airport(): void
    {
        $rental = $this->rental(['current_airport_id' => Airport::factory()->create()->id]);
        $this->charged($rental, 1440);

        $result = $this->calc->execute($rental, Carbon::parse('2026-12-14'));

        $this->assertSame(['dropOff'], array_column($result['lines'], 'key'));
        $this->assertSame(900.0, $result['total']);
    }

    public function test_rentals_from_before_periods_only_pay_drop_off(): void
    {
        $rental = $this->rental(['started_at' => null, 'return_by' => null]);

        $this->assertSame(0.0, $this->calc->execute($rental, Carbon::parse('2026-12-30'))['total']);
    }
}
