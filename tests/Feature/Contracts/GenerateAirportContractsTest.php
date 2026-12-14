<?php

namespace Tests\Feature\Contracts;

use App\Models\Airport;
use App\Models\Contract;
use App\Models\Enums\CargoType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GenerateAirportContractsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Airport $airport;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('cargo_types')->insert([
            ['type' => CargoType::Cargo, 'text' => 'Building materials'],
            ['type' => CargoType::Passenger, 'text' => 'Locals'],
        ]);

        $this->user = User::factory()->create();
        $hub = Airport::factory()->hub()->create();
        $this->airport = Airport::factory()->nearby($hub)->create(['identifier' => 'TEST', 'size' => 1]);
        Airport::factory()->nearby($this->airport)->count(5)->create();
    }

    public function test_tops_up_an_airport_with_few_contracts(): void
    {
        $response = $this->actingAs($this->user)
            ->from(route('airport', ['icao' => 'TEST']))
            ->post(route('contracts.generate', ['icao' => 'test']));

        $response->assertRedirect(route('airport', ['icao' => 'TEST']));
        $this->assertGreaterThan(0, Contract::where('dep_airport_id', $this->airport->id)->count());
    }

    public function test_leaves_a_well_stocked_airport_alone(): void
    {
        Contract::factory()->count(21)->create([
            'dep_airport_id' => $this->airport->id,
            'is_available' => true,
        ]);

        $this->actingAs($this->user)->post(route('contracts.generate', ['icao' => 'TEST']));

        $this->assertSame(21, Contract::where('dep_airport_id', $this->airport->id)->count());
    }

    public function test_unknown_airport_is_not_found(): void
    {
        $this->actingAs($this->user)
            ->post(route('contracts.generate', ['icao' => 'NOPE']))
            ->assertNotFound();
    }

    public function test_requires_login(): void
    {
        $this->post(route('contracts.generate', ['icao' => 'TEST']))
            ->assertRedirect();
        $this->assertSame(0, Contract::count());
    }
}
