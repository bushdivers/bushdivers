<?php

namespace Tests\Unit\Services\Contract;

use App\Models\Airport;
use App\Models\Enums\CargoType;
use App\Models\User;
use App\Services\Contracts\GenerateContracts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Generation is random, so these check what must always hold: where
 * contracts may go, and when none are made.
 */
class GenerateContractsTest extends TestCase
{
    use RefreshDatabase;

    protected Airport $origin;

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('cargo_types')->insert([
            ['type' => CargoType::Cargo, 'text' => 'Solar Panels'],
            ['type' => CargoType::Passenger, 'text' => 'Locals'],
        ]);
        $this->actingAs(User::factory()->create());
        $this->origin = $this->airport('AYMR', -6.36188, 143.23070);
    }

    public function test_a_closed_airport_gets_no_contracts(): void
    {
        $this->airport('AYMN', -6.14617, 143.65733);
        $this->origin->forceFill(['closed' => true])->save();

        $this->assertNull(app(GenerateContracts::class)->execute($this->origin, 10));
    }

    public function test_no_contracts_without_an_airport_in_range(): void
    {
        $this->airport('YSSY', -33.94610, 151.17720); // ~1,650 nm away

        $this->assertNull(app(GenerateContracts::class)->execute($this->origin, 10));
    }

    public function test_contracts_only_go_to_open_public_airports_in_range(): void
    {
        $this->airport('AYMN', -6.14617, 143.65733);           // ~28 nm
        $this->airport('AYMH', -5.82781, 144.29953);           // ~71 nm
        $this->airport('AYPY', -9.44338, 147.22000, true);     // ~300 nm, hub
        $this->airport('YSSY', -33.94610, 151.17720);          // too far
        $this->airport('AYWK', -3.58383, 143.66900, false, ['closed' => true]);
        $this->airport('XPVT', -6.20000, 143.40000, false, ['user_id' => User::factory()->create()->id]);

        foreach (range(1, 5) as $_) {
            $contracts = array_filter(app(GenerateContracts::class)->execute($this->origin, 20));

            $this->assertNotEmpty($contracts);
            foreach ($contracts as $contract) {
                $this->assertSame('AYMR', $contract['departure']);
                $this->assertContains($contract['destination'], ['AYMN', 'AYMH', 'AYPY']);
            }
        }
    }

    public function test_a_hub_in_range_always_gets_a_contract(): void
    {
        $this->airport('AYMN', -6.14617, 143.65733);
        $this->airport('AYPY', -9.44338, 147.22000, true);

        foreach (range(1, 5) as $_) {
            $destinations = array_column(array_filter(app(GenerateContracts::class)->execute($this->origin, 10)), 'destination');

            $this->assertContains('AYPY', $destinations);
        }
    }

    public function test_to_hub_makes_one_contract_to_a_hub(): void
    {
        $this->airport('AYMN', -6.14617, 143.65733);
        $this->airport('AYPY', -9.44338, 147.22000, true);

        $contracts = array_values(array_filter(app(GenerateContracts::class)->execute($this->origin, 10, true)));

        $this->assertCount(1, $contracts);
        $this->assertSame('AYPY', $contracts[0]['destination']);
    }

    private function airport(string $icao, float $lat, float $lon, bool $hub = false, array $extra = []): Airport
    {
        return Airport::factory()->create([
            'identifier' => $icao, 'lat' => $lat, 'lon' => $lon, 'is_hub' => $hub,
            'hub_in_progress' => false, 'is_thirdparty' => false, 'user_id' => null, 'closed' => false,
            ...$extra,
        ]);
    }
}
