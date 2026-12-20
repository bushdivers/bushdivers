<?php

namespace Tests\Feature\General;

use App\Models\Airport;
use App\Models\Pirep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_shows_community_stats_to_guests(): void
    {
        $pilot = User::factory()->create(['is_active' => true]);
        User::factory()->create(['is_active' => false]);
        Pirep::factory()->complete()->count(3)->create(['user_id' => $pilot->id]);
        Pirep::factory()->inProgress()->create(['user_id' => $pilot->id]);
        // Pirep factories add airports of their own, some of them hubs.
        $hubs = Airport::where('is_hub', true)->count();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->where('stats.flights', 3)
                ->where('stats.pilots', 1)
                ->where('stats.hubs', $hubs));
    }

    public function test_landing_page_sends_signed_in_pilots_home(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_privacy_page_is_public(): void
    {
        $this->get('/privacy')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('General/Privacy'));
    }

    public function test_error_page_renders(): void
    {
        $this->get('/error')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('General/Error'));
    }

    public function test_supporters_page_has_been_removed(): void
    {
        $this->get('/supporters')->assertNotFound();
    }
}
