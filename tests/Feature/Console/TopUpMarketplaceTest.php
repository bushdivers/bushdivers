<?php

namespace Tests\Feature\Console;

use App\Models\Airport;
use App\Models\Fleet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TopUpMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_tops_up_types_for_sale_around_active_pilots_only(): void
    {
        $active = Airport::factory()->create(['identifier' => 'AYMR', 'size' => 4, 'lat' => -6.36188, 'lon' => 143.23070]);
        $idle = Airport::factory()->create(['identifier' => 'PAMX', 'size' => 4, 'lat' => 61.7, 'lon' => -149.9]);
        User::factory()->create(['current_airport_id' => $active->id]);
        User::factory()->create(['current_airport_id' => $idle->id, 'updated_at' => now()->subDays(60)]);

        $forSale = Fleet::factory()->create(['popularity' => 1, 'size' => 'S', 'used_low_price' => 50000, 'used_high_price' => 60000]);
        $notSold = Fleet::factory()->create(['popularity' => 1, 'size' => 'S', 'used_low_price' => 0]);

        $this->artisan('va:top-up-marketplace')->assertSuccessful();

        // Popularity 1 and size S keep 10 for sale.
        $this->assertDatabaseCount('aircraft', 10);
        $this->assertDatabaseMissing('aircraft', ['fleet_id' => $notSold->id]);
        $this->assertDatabaseMissing('aircraft', ['current_airport_id' => $idle->id]);

        // A second run finds nothing missing.
        $this->artisan('va:top-up-marketplace')->assertSuccessful();
        $this->assertDatabaseCount('aircraft', 10);
        $this->assertSame(10, $forSale->aircraft()->count());
    }
}
