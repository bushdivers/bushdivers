<?php

namespace Tests\Unit\Services\Contract;

use App\Models\Contract;
use App\Models\Enums\CargoType;
use App\Models\FleetVariant;
use App\Services\Contracts\CountContractsThatFit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CountContractsThatFitTest extends TestCase
{
    use RefreshDatabase;

    public function test_counts_cargo_within_payload_and_passengers_within_seats(): void
    {
        $variant = FleetVariant::factory()->create(['pax_capacity' => 7, 'cargo_capacity' => 800]);
        $contracts = collect([
            Contract::factory()->make(['cargo_type' => CargoType::Cargo, 'payload' => 800, 'cargo_qty' => 800]),
            Contract::factory()->make(['cargo_type' => CargoType::Cargo, 'payload' => 900, 'cargo_qty' => 900]),
            Contract::factory()->make(['cargo_type' => CargoType::Passenger, 'cargo_qty' => 4, 'payload' => null]),
            Contract::factory()->make(['cargo_type' => CargoType::Passenger, 'cargo_qty' => 8, 'payload' => null]),
            // Seven seats, but 7 × 170 lb is over the 800 lb payload.
            Contract::factory()->make(['cargo_type' => CargoType::Passenger, 'cargo_qty' => 7, 'payload' => null]),
        ]);

        $this->assertSame(2, $this->app->make(CountContractsThatFit::class)->execute($contracts, $variant));
    }
}
