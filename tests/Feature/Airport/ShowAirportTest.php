<?php

namespace Tests\Feature\Airport;

use App\Models\Airport;
use App\Models\Contract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class ShowAirportTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.checkwx.key', 'test-key');
        Config::set('services.checkwx.url', 'https://example.com');

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_can_open(): void
    {
        $hub = Airport::factory()->hub()->create(['identifier' => 'TEST2']);
        Airport::factory()->nearby($hub)->create(['identifier' => 'TEST']);
        Airport::factory()->nearby($hub)->count(5)->create();

        $response = $this->get(route('airport', ['icao' => 'TEST']));

        $response
            ->assertOk()
            ->assertInertia(
                fn ($page) =>
                    $page->where('airport.identifier', 'TEST')
                        ->has('aircraft')
                        ->has('contracts')
            );
    }

    public function test_opening_does_not_generate_contracts(): void
    {
        $hub = Airport::factory()->hub()->create();
        Airport::factory()->nearby($hub)->create(['identifier' => 'TEST', 'size' => 1]);
        Airport::factory()->nearby($hub)->count(5)->create();

        $this->get(route('airport', ['icao' => 'TEST']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('needsContracts', true));

        $this->assertSame(0, Contract::count());
    }

    public function test_does_not_ask_for_contracts_when_well_stocked(): void
    {
        $airport = Airport::factory()->create(['identifier' => 'TEST', 'size' => 1]);
        Contract::factory()->count(21)->create(['dep_airport_id' => $airport->id, 'is_available' => true]);

        $this->get(route('airport', ['icao' => 'TEST']))
            ->assertInertia(fn ($page) => $page->where('needsContracts', false));
    }

    public function test_without_an_icao_opens_the_pilots_airport(): void
    {
        $here = Airport::factory()->create(['identifier' => 'AYMH']);
        $this->user->update(['current_airport_id' => $here->id]);

        $this->get(route('airport'))->assertRedirect(route('airport', 'AYMH'));
    }

    public function test_fails_if_not_found(): void
    {
        $response = $this->get(route('airport', ['icao' => 'NOTEXIST']));
        $response->assertSessionHas('error');
    }
}
