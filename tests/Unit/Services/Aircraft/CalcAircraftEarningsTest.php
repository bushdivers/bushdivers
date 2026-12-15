<?php

namespace Tests\Unit\Services\Aircraft;

use App\Models\Aircraft;
use App\Models\Enums\TransactionTypes;
use App\Models\Pirep;
use App\Models\User;
use App\Services\Aircraft\CalcAircraftEarnings;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CalcAircraftEarningsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected CalcAircraftEarnings $calc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->calc = $this->app->make(CalcAircraftEarnings::class);
    }

    private function paid(Pirep $pirep, float $total, int $type = TransactionTypes::FlightPay, ?Carbon $at = null): void
    {
        DB::table('user_accounts')->insert([
            'user_id' => $this->user->id,
            'type' => $type,
            'total' => $total,
            'flight_id' => $pirep->id,
            'created_at' => $at ?? now(),
        ]);
    }

    public function test_counts_pay_in_owned_aircraft_and_rentals_only(): void
    {
        $owned = Aircraft::factory()->create(['owner_id' => $this->user->id]);
        $fleet = Aircraft::factory()->create(['owner_id' => 0]);

        $this->paid(Pirep::factory()->create(['user_id' => $this->user->id, 'aircraft_id' => $owned->id]), 1000);
        $this->paid(Pirep::factory()->create(['user_id' => $this->user->id, 'aircraft_id' => 999, 'is_rental' => true]), 300);
        $this->paid(Pirep::factory()->create(['user_id' => $this->user->id, 'aircraft_id' => $fleet->id]), 500);

        $this->assertEquals(1300, $this->calc->forPilot($this->user->id));
        $this->assertEquals(1000, $this->calc->forAircraft($this->user->id, $owned->id));
    }

    public function test_ignores_fees_and_older_pay(): void
    {
        $owned = Aircraft::factory()->create(['owner_id' => $this->user->id]);
        $pirep = Pirep::factory()->create(['user_id' => $this->user->id, 'aircraft_id' => $owned->id]);

        $this->paid($pirep, 1000);
        $this->paid($pirep, -200, TransactionTypes::FlightFeesFuel);
        $this->paid($pirep, 700, TransactionTypes::FlightPay, now()->subMonths(2));

        $this->assertEquals(1000, $this->calc->forPilot($this->user->id, now()->startOfMonth()));
    }
}
