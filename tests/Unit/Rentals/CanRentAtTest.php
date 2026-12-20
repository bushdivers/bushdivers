<?php

namespace Tests\Unit\Rentals;

use App\Models\Airport;
use App\Models\Fleet;
use App\Services\Rentals\CanRentAt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CanRentAtTest extends TestCase
{
    use RefreshDatabase;

    protected CanRentAt $canRentAt;

    protected function setUp(): void
    {
        parent::setUp();
        $this->canRentAt = $this->app->make(CanRentAt::class);
    }

    public function test_large_airport_can_rent(): void
    {
        $fleet = Fleet::factory()->create(['is_rental' => true, 'rental_size' => 0]);
        $airport = Airport::factory()->create(['size' => 4, 'is_hub' => false]);

        $this->assertTrue($this->canRentAt->execute($fleet, $airport));
    }

    public function test_small_non_hub_cannot_rent(): void
    {
        $fleet = Fleet::factory()->create(['is_rental' => true, 'rental_size' => 0]);
        $airport = Airport::factory()->create(['size' => 3, 'is_hub' => false]);

        $this->assertFalse($this->canRentAt->execute($fleet, $airport));
    }

    public function test_small_hub_rents_small_aircraft_only(): void
    {
        $small = Fleet::factory()->create(['is_rental' => true, 'rental_size' => 0]);
        $large = Fleet::factory()->create(['is_rental' => true, 'rental_size' => 1]);
        $airport = Airport::factory()->create(['size' => 2, 'is_hub' => true]);

        $this->assertTrue($this->canRentAt->execute($small, $airport));
        $this->assertFalse($this->canRentAt->execute($large, $airport));
    }

    public function test_type_not_offered_for_rent(): void
    {
        $fleet = Fleet::factory()->create(['is_rental' => false]);
        $airport = Airport::factory()->create(['size' => 5, 'is_hub' => true]);

        $this->assertFalse($this->canRentAt->execute($fleet, $airport));
    }
}
