<?php

namespace Tests\Unit\Finance;

use App\Models\Aircraft;
use App\Models\Fleet;
use App\Models\Loan;
use App\Models\User;
use App\Services\Finance\Loans\CalcCreditLimit;
use Database\Seeders\RankSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalcCreditLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RankSeeder::class);
    }

    public function test_limit_is_the_rank_base_plus_a_quarter_of_owned_aircraft(): void
    {
        $user = User::factory()->create(['rank_id' => 4, 'points' => 600]); // Captain
        $fleet = Fleet::factory()->create(['used_high_price' => 200000, 'used_low_price' => 100000, 'tbo_mins' => 1000]);
        Aircraft::factory()->create(['owner_id' => $user->id, 'fleet_id' => $fleet->id, 'flight_time_mins' => 10]);
        Aircraft::factory()->create(['owner_id' => $user->id, 'fleet_id' => $fleet->id, 'flight_time_mins' => 5000]);

        $credit = app(CalcCreditLimit::class)->execute($user);

        $this->assertSame(300000.0, $credit['aircraftValue']);
        $this->assertSame(175000.0, $credit['limit']);
        $this->assertSame(['name' => 'Senior Captain', 'points' => 300, 'limit' => 215000.0], $credit['nextRank']);
    }

    public function test_top_rank_has_no_next_rank(): void
    {
        $user = User::factory()->create(['rank_id' => 5]);

        $credit = app(CalcCreditLimit::class)->execute($user);

        $this->assertSame(140000.0, $credit['limit']);
        $this->assertNull($credit['nextRank']);
    }

    public function test_available_is_the_limit_less_what_is_owed(): void
    {
        $user = User::factory()->create(['rank_id' => 2]);
        Loan::factory()->for($user)->create(['total_remaining' => 20000]);
        Loan::factory()->for($user)->create(['total_remaining' => 0, 'is_paid' => true]);

        $this->assertSame(5000.0, app(CalcCreditLimit::class)->available($user));

        $user->activeLoan->forceFill(['total_remaining' => 30000])->save();
        $this->assertSame(0.0, app(CalcCreditLimit::class)->available($user->fresh()));
    }
}
