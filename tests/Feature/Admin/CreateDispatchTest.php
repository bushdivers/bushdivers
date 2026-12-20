<?php

namespace Tests\Feature\Admin;

use App\Models\Airport;
use App\Models\CargoType;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CargoTypesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CreateDispatchTest extends TestCase
{
    use RefreshDatabase;

    protected Airport $airport;
    protected Airport $destinationAirport;

    protected User $user;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->airport = Airport::factory()->create();
        $this->destinationAirport = Airport::factory()->create(['identifier' => 'DEST']);

        // Seed contract types if needed
        $this->seed(CargoTypesSeeder::class);

        // Create a user and an admin for testing
        $this->user = User::factory()->create()->fresh();
        $this->admin = User::factory()->create(['is_admin' => true])->fresh();
        $this->admin->roles()->save(Role::where('role', 'dispatcher')->first()); // Assign dispatcher role to admin

    }

    protected function submitContract(array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->admin)->post(route('admin.dispatch.create'), [
            'source_airport_id' => $this->airport->identifier,
            'destination_airport_id' => $this->destinationAirport->identifier,
            'cargo_type_id' => CargoType::where('text', 'Tourists')->value('id'),
            'cargo_qty' => 6,
            'copies' => 1,
            ...$data,
        ]);
    }

    public function test_create_dispatch_page_lists_cargo_types(): void
    {
        $this->actingAs($this->admin)->get(route('admin.dispatch'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/CreateContract')
                ->where('maxCopies', 10)
                ->where('cargoTypes', fn ($types) => collect($types)->contains(fn ($t) => $t['name'] === 'Tourists' && $t['kind'] === 'passenger')
                    && collect($types)->contains(fn ($t) => $t['name'] === 'General Cargo' && $t['kind'] === 'cargo')));
    }

    public function test_inaccessible_to_non_dispatchers(): void
    {
        $this->actingAs($this->user)->get(route('admin.dispatch'))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->actingAs($this->user)->post(route('admin.dispatch.create'), [])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseCount('contracts', 0);
    }

    public function test_creates_copies_of_a_passenger_contract(): void
    {
        $this->submitContract(['copies' => 3])
            ->assertRedirect()
            ->assertSessionHas('success', "Created 3 contracts {$this->airport->identifier} → DEST");

        $this->assertDatabaseCount('contracts', 3);
        $this->assertDatabaseHas('contracts', [
            'dep_airport_id' => $this->airport->id,
            'arr_airport_id' => $this->destinationAirport->id,
            'cargo' => 'Tourists',
            'cargo_qty' => 6,
            'pax' => 6,
        ]);
    }

    public function test_creates_a_cargo_contract_of_the_chosen_type(): void
    {
        $this->submitContract(['cargo_type_id' => CargoType::where('text', 'Perishable Goods')->value('id'), 'cargo_qty' => 800]);

        $this->assertDatabaseHas('contracts', ['cargo' => 'Perishable Goods', 'payload' => 800]);
    }

    public function test_rejects_bad_input(): void
    {
        $this->submitContract([
            'source_airport_id' => '',
            'cargo_type_id' => 9999,
            'copies' => 11,
            'cargo_qty' => 0,
        ])->assertSessionHasErrors(['source_airport_id', 'cargo_type_id', 'copies', 'cargo_qty']);

        $this->submitContract(['destination_airport_id' => $this->airport->identifier])
            ->assertSessionHasErrors(['destination_airport_id']);
        $this->assertDatabaseCount('contracts', 0);
    }

    public function test_preview_names_the_airports_and_the_base_pay(): void
    {
        $this->actingAs($this->admin)->getJson(route('admin.dispatch.preview', [
            'from' => strtolower($this->airport->identifier),
            'to' => 'DEST',
            'cargo_type_id' => CargoType::where('text', 'Tourists')->value('id'),
            'qty' => 6,
        ]))
            ->assertOk()
            ->assertJsonPath('from.icao', $this->airport->identifier)
            ->assertJsonPath('to.icao', 'DEST')
            ->assertJsonStructure(['distance', 'basePay']);

        $this->actingAs($this->admin)->getJson(route('admin.dispatch.preview', ['from' => 'ZZZZ']))
            ->assertOk()
            ->assertJson(['from' => null, 'to' => null, 'distance' => null, 'basePay' => null]);
    }
}
