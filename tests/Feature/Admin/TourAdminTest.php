<?php

namespace Tests\Feature\Admin;

use App\Models\Airport;
use App\Models\Fleet;
use App\Models\Role;
use App\Models\Tour;
use App\Models\TourAircraft;
use App\Models\TourCheckpoint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TourAdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
        $this->admin->roles()->attach(Role::factory()->create(['role' => 'tour_admin']));
    }

    public function test_lists_drafts_first_with_counts(): void
    {
        Tour::factory()->create(['title' => 'A published', 'is_published' => true]);
        $draft = Tour::factory()->create(['title' => 'Z draft', 'is_published' => false]);
        TourCheckpoint::factory()->create(['tour_id' => $draft->id, 'section' => 1]);

        $this->actingAs($this->admin)->get('/admin/tours')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/TourList')
                ->where('tours.0.title', 'Z draft')
                ->where('tours.0.published', false)
                ->where('tours.0.legs', 1)
                ->where('tours.1.title', 'A published'));
    }

    public function test_the_tour_page_has_checkpoints_in_order_and_unused_types(): void
    {
        $tour = Tour::factory()->create();
        $second = Airport::factory()->create(['identifier' => 'BBBB']);
        $first = Airport::factory()->create(['identifier' => 'AAAA']);
        TourCheckpoint::factory()->create(['tour_id' => $tour->id, 'section' => 2, 'checkpoint_airport_id' => $second->id]);
        TourCheckpoint::factory()->create(['tour_id' => $tour->id, 'section' => 1, 'checkpoint_airport_id' => $first->id]);
        $used = Fleet::factory()->create(['type' => 'C208']);
        $unused = Fleet::factory()->create(['type' => 'DHC2']);
        TourAircraft::factory()->create(['tour_id' => $tour->id, 'fleet_id' => $used->id]);

        $this->actingAs($this->admin)->get("/admin/tours/{$tour->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/TourDetail')
                ->where('tour.checkpoints.0.identifier', 'AAAA')
                ->where('tour.checkpoints.1.identifier', 'BBBB')
                ->where('tour.aircraft.0.type', 'C208')
                ->has('fleet', 1)
                ->where('fleet.0.id', $unused->id)
                ->has('difficulties', 4));
    }

    public function test_deleting_a_tour_returns_to_the_list(): void
    {
        $tour = Tour::factory()->create();

        $this->actingAs($this->admin)->delete("/admin/tours/{$tour->id}")
            ->assertRedirect(route('admin.tours'));
        $this->assertModelMissing($tour);
    }

    public function test_creates_a_tour_adds_checkpoints_in_order_and_publishes_it(): void
    {
        foreach (['AYMR', 'AYMN', 'AYMH'] as $icao) {
            Airport::factory()->create(['identifier' => $icao]);
        }

        $this->actingAs($this->admin)
            ->post('/admin/tours', ['title' => 'Highlands', 'description' => 'Up the valleys', 'start' => 'AYMR']);
        $tour = Tour::where('title', 'Highlands')->firstOrFail();
        $this->assertFalse((bool) $tour->is_published);

        $this->actingAs($this->admin)->post("/admin/tours/{$tour->id}/checkpoint", ['checkpoint' => 'AYMN']);
        $this->actingAs($this->admin)->post("/admin/tours/{$tour->id}/publish")
            ->assertSessionHas('error', 'Tour requires at least 2 checkpoints');

        $this->actingAs($this->admin)->post("/admin/tours/{$tour->id}/checkpoint", ['checkpoint' => 'AYMH']);
        $this->assertSame(['AYMN', 'AYMH'], TourCheckpoint::where('tour_id', $tour->id)->orderBy('section')
            ->with('airport')->get()->pluck('airport.identifier')->all());

        $this->actingAs($this->admin)->post("/admin/tours/{$tour->id}/publish")
            ->assertSessionHas('success', 'Tour has been published');
        $this->assertTrue((bool) $tour->fresh()->is_published);
    }

    public function test_refuses_an_unknown_start_or_checkpoint_airport(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/tours', ['title' => 'Nowhere', 'description' => 'x', 'start' => 'ZZZZ'])
            ->assertSessionHas('error', 'Invalid starting airport identifier');
        $this->assertSame(0, Tour::count());

        $tour = Tour::factory()->create();
        $this->actingAs($this->admin)->post("/admin/tours/{$tour->id}/checkpoint", ['checkpoint' => 'ZZZZ'])
            ->assertSessionHas('error', 'Invalid checkpoint airport identifier');
        $this->assertSame(0, TourCheckpoint::count());
    }

    public function test_checkpoints_and_publishing_need_a_real_tour(): void
    {
        Airport::factory()->create(['identifier' => 'AYMN']);

        $this->actingAs($this->admin)->post('/admin/tours/999/checkpoint', ['checkpoint' => 'AYMN'])->assertNotFound();
        $this->actingAs($this->admin)->post('/admin/tours/999/publish')->assertNotFound();
    }
}
