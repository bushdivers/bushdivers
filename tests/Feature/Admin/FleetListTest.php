<?php

namespace Tests\Feature\Admin;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Fleet;
use App\Models\Manufacturer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FleetListTest extends TestCase
{
    use RefreshDatabase;

    protected User $fleetAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fleetAdmin = User::factory()->create();
        $this->fleetAdmin->roles()->attach(Role::factory()->create(['role' => 'fleet_admin']));
    }

    public function test_lists_company_aircraft_types_and_makers(): void
    {
        $hub = Airport::factory()->create(['identifier' => 'AYPY', 'is_hub' => true]);
        $maker = Manufacturer::factory()->create(['name' => 'de Havilland Canada']);
        $fleet = Fleet::factory()->create(['type' => 'DHC2', 'name' => 'Beaver', 'manufacturer' => 'de Havilland Canada', 'manufacturer_id' => $maker->id, 'aircraft_type' => 1, 'company_fleet' => true]);
        // The factory adds a default variant.
        $fleet->defaultVariant()->update(['pax_capacity' => 6]);
        Aircraft::factory()->atAirport($hub)->create(['fleet_id' => $fleet->id, 'owner_id' => 0, 'registration' => 'P2-BDA', 'hub_id' => $hub->id]);
        Aircraft::factory()->atAirport($hub)->create(['fleet_id' => $fleet->id, 'owner_id' => $this->fleetAdmin->id]);

        $this->actingAs($this->fleetAdmin)->get('/admin/fleet?tab=types')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/FleetList')
                ->where('tab', 'types')
                ->has('aircraft', 1)
                ->where('aircraft.0.registration', 'P2-BDA')
                ->where('aircraft.0.hub', 'AYPY')
                ->has('aircraft.0.salePrice')
                ->where('types.0.type', 'DHC2')
                ->where('types.0.manufacturer', 'de Havilland Canada')
                ->where('types.0.category', 'Piston Single')
                ->where('types.0.seats', 6)
                ->where('types.0.companyAircraft', 1)
                ->where('types.0.variants', 1)
                ->where('manufacturers.0.types', 1)
                ->where('hubs', ['AYPY']));
    }

    public function test_an_unknown_tab_shows_the_fleet(): void
    {
        $this->actingAs($this->fleetAdmin)->get('/admin/fleet?tab=nope')
            ->assertInertia(fn (Assert $page) => $page->where('tab', 'fleet'));
    }

    public function test_deleting_a_type_or_aircraft_needs_a_delete_request(): void
    {
        $fleet = Fleet::factory()->create();

        $this->actingAs($this->fleetAdmin)->get("/admin/fleet/delete/{$fleet->id}")->assertNotFound();
        $this->actingAs($this->fleetAdmin)->delete("/admin/fleet/{$fleet->id}")->assertSessionHas('success');
        $this->assertModelMissing($fleet);
    }

    public function test_the_type_page_has_its_variants_and_the_form_choices(): void
    {
        $maker = Manufacturer::factory()->create(['name' => 'Cessna']);
        $fleet = Fleet::factory()->create(['type' => 'C208', 'manufacturer_id' => $maker->id, 'tbo_mins' => 3600 * 60]);

        $this->actingAs($this->fleetAdmin)->get("/admin/fleet/edit/{$fleet->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/FleetEdit')
                ->where('fleet.type', 'C208')
                ->where('fleet.manufacturerId', $maker->id)
                ->where('fleet.tboHours', 3600)
                ->has('fleet.variants', 1)
                ->where('fleet.variants.0.isDefault', true)
                ->has('fleet.liveries', 0)
                ->where('manufacturers.0.name', 'Cessna')
                ->has('categories'));

        $this->actingAs($this->fleetAdmin)->get('/admin/fleet/create')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/FleetEdit')->where('fleet', null));
    }

    public function test_deleting_a_type_returns_to_the_types_list(): void
    {
        $fleet = Fleet::factory()->create();

        $this->actingAs($this->fleetAdmin)->delete("/admin/fleet/{$fleet->id}")
            ->assertRedirect(route('admin.fleet', ['tab' => 'types']));
    }

    public function test_pilots_cannot_open_it(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/fleet')->assertRedirect();
    }
}
