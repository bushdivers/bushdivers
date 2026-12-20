<?php

namespace Tests\Feature\Rentals;

use App\Models\Airport;
use App\Models\Fleet;
use App\Models\Pirep;
use App\Models\Rental;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturnAndExtendRentalTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Rental $rental;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $home = Airport::factory()->create();
        $this->rental = Rental::factory()->create([
            'user_id' => $this->user->id,
            'fleet_id' => Fleet::factory()->create(['rental_cost' => 100]),
            'current_airport_id' => $home->id,
            'rental_airport_id' => $home->id,
            'started_at' => now()->subDay(),
            'return_by' => Carbon::parse('2026-12-20 10:00'),
        ]);
    }

    public function test_pilot_returns_their_rental(): void
    {
        $this->actingAs($this->user)->post("/rentals/end/{$this->rental->id}")
            ->assertSessionHas('success');

        $this->assertFalse($this->rental->refresh()->is_active);
    }

    public function test_cannot_return_someone_elses_rental(): void
    {
        $this->actingAs(User::factory()->create())->post("/rentals/end/{$this->rental->id}")
            ->assertNotFound();

        $this->assertTrue($this->rental->refresh()->is_active);
    }

    public function test_cannot_return_during_a_flight(): void
    {
        Pirep::factory()->inProgress()->create(['user_id' => $this->user->id, 'aircraft_id' => $this->rental->id, 'is_rental' => true]);

        $this->actingAs($this->user)->post("/rentals/end/{$this->rental->id}")
            ->assertSessionHas('error');

        $this->assertTrue($this->rental->refresh()->is_active);
    }

    public function test_extend_moves_the_return_date_a_day(): void
    {
        $this->actingAs($this->user)->post("/rentals/{$this->rental->id}/extend")
            ->assertSessionHas('success');

        $this->assertEquals(Carbon::parse('2026-12-21 10:00'), $this->rental->refresh()->return_by);
    }

    public function test_cannot_extend_someone_elses_rental(): void
    {
        $this->actingAs(User::factory()->create())->post("/rentals/{$this->rental->id}/extend")
            ->assertNotFound();
    }

    public function test_week_late_rentals_are_returned(): void
    {
        $this->rental->return_by = now()->subDays(8);
        $this->rental->save();

        $this->artisan('va:return-late-rentals')->assertSuccessful();

        $this->assertFalse($this->rental->refresh()->is_active);
    }

    public function test_rentals_less_than_a_week_late_are_kept(): void
    {
        $this->rental->return_by = now()->subDays(6);
        $this->rental->save();

        $this->artisan('va:return-late-rentals')->assertSuccessful();

        $this->assertTrue($this->rental->refresh()->is_active);
    }
}
