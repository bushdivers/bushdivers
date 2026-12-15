<?php

namespace Tests\Feature\Admin;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HubsListTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_open_hubs_before_planned_ones_with_counts(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $open = Airport::factory()->create(['identifier' => 'ZZOP', 'is_hub' => true, 'hub_in_progress' => false]);
        Airport::factory()->create(['identifier' => 'AAPL', 'is_hub' => true, 'hub_in_progress' => true]);
        Airport::factory()->create(['identifier' => 'NOTH', 'is_hub' => false]);
        Aircraft::factory()->atAirport($open)->create(['owner_id' => 0, 'hub_id' => $open->id]);

        $this->actingAs($admin)->get('/admin/hubs')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/HubsList')
                ->has('hubs', 2)
                ->where('hubs.0.identifier', 'ZZOP')
                ->where('hubs.0.planned', false)
                ->where('hubs.0.basedAircraft', 1)
                ->where('hubs.0.aircraftHere', 1)
                ->where('hubs.1.identifier', 'AAPL')
                ->where('hubs.1.planned', true));
    }
}
