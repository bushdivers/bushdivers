<?php

namespace Tests\Unit\Rentals;

use App\Models\Airport;
use App\Models\Enums\TransactionTypes;
use App\Models\Fleet;
use App\Models\Rental;
use App\Models\User;
use App\Services\Rentals\EndRental;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndRentalTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Airport $home;
    protected EndRental $endRental;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->home = Airport::factory()->create(['identifier' => 'AYMR', 'is_hub' => true]);
        $this->endRental = $this->app->make(EndRental::class);
    }

    private function rental(array $attrs = []): Rental
    {
        return Rental::factory()->create(array_merge([
            'fleet_id' => Fleet::factory()->create(['rental_cost' => 200])->id,
            'user_id' => $this->user->id,
            'current_airport_id' => $this->home->id,
            'rental_airport_id' => $this->home->id,
        ], $attrs));
    }

    public function test_rental_made_inactive(): void
    {
        $rental = $this->rental();

        $this->endRental->execute($rental);

        $this->assertFalse($rental->refresh()->is_active);
    }

    public function test_charges_the_return_charges(): void
    {
        $rental = $this->rental([
            'started_at' => Carbon::parse('2026-12-10'),
            'return_by' => Carbon::parse('2026-12-13'),
        ]);

        $charged = $this->endRental->execute($rental, Carbon::parse('2026-12-14 12:00'));

        // Minimum 2 h at $200 (nothing flown) and 2 days late at $150.
        $this->assertSame(700.0, $charged);
        $this->assertDatabaseHas('user_accounts', [
            'user_id' => $this->user->id,
            'type' => TransactionTypes::Rental,
            'total' => -700,
        ]);
    }

    public function test_nothing_charged_when_nothing_is_owed(): void
    {
        $this->endRental->execute($this->rental());

        $this->assertDatabaseMissing('user_accounts', ['user_id' => $this->user->id]);
    }

    public function test_returning_twice_charges_once(): void
    {
        $rental = $this->rental([
            'started_at' => Carbon::parse('2026-12-10'),
            'return_by' => Carbon::parse('2026-12-13'),
        ]);
        $stale = Rental::find($rental->id);

        $this->assertSame(700.0, $this->endRental->execute($rental, Carbon::parse('2026-12-14 12:00')));
        $this->assertSame(0.0, $this->endRental->execute($stale, Carbon::parse('2026-12-14 12:00')));

        $this->assertDatabaseCount('user_accounts', 1);
    }
}
