<?php

namespace Tests\Unit\Services\Aircraft;

use App\Models\AccountLedger;
use App\Models\Fleet;
use App\Models\Airport;
use App\Models\Enums\TransactionTypes;
use App\Models\User;
use App\Services\Aircraft\PurchaseAircraft;
use App\Services\Aircraft\PurchaseRefused;
use App\Services\Aircraft\CreateAircraft;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class PurchaseAircraftTest extends TestCase
{
    use RefreshDatabase;

    public function test_money_is_not_taken_when_the_aircraft_cannot_be_built(): void
    {
        $user = User::factory()->create();
        DB::table('user_accounts')->insert(['user_id' => $user->id, 'type' => TransactionTypes::Bonus, 'total' => 10000000]);
        $hq = Airport::factory()->create();
        $fleet = Fleet::factory()->create(['hq_airport_id' => $hq->id, 'can_purchase_new' => true, 'new_price' => 10000]);

        $this->mock(CreateAircraft::class)->shouldReceive('execute')->andThrow(new RuntimeException('build failed'));

        try {
            $this->app->make(PurchaseAircraft::class)->buyNew($fleet, null, $hq, $hq, 'N1234', $user);
            $this->fail('Expected the purchase to fail');
        } catch (RuntimeException $e) {
            $this->assertSame('build failed', $e->getMessage());
        }

        $this->assertDatabaseMissing('user_accounts', ['user_id' => $user->id, 'type' => TransactionTypes::AircraftPurchase]);
    }

    public function test_the_fleet_cannot_spend_more_than_the_airline_has(): void
    {
        AccountLedger::factory()->create(['total' => 5000]);
        $hq = Airport::factory()->create();
        $fleet = Fleet::factory()->create(['hq_airport_id' => $hq->id, 'can_purchase_new' => true, 'new_price' => 10000]);

        $this->expectException(PurchaseRefused::class);
        $this->app->make(PurchaseAircraft::class)->buyNew($fleet, null, $hq, $hq, 'N1234', null);
    }
}
