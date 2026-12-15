<?php

namespace Tests\Feature\Crew;

use App\Models\Airport;
use App\Models\Enums\PirepState;
use App\Models\Enums\SimType;
use App\Models\Pirep;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShowPilotTest extends TestCase
{
    use RefreshDatabase;

    protected User $pilot;

    protected User $viewer;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 12:00:00');
        Artisan::call('db:seed --class=RankSeeder');
        $this->pilot = User::factory()->create([
            'name' => 'Russell West',
            'email' => 'russ@example.com',
            'points' => 420,
            'flights' => 2,
            'flights_time' => 90,
            'bio' => 'Weekend bush pilot.',
            'country' => 'United Kingdom',
            'simulator' => SimType::MSFS2024,
            'discord_username' => 'russ_flies',
        ]);
        $this->viewer = User::factory()->create();
    }

    public function test_another_member_sees_the_profile_without_private_details(): void
    {
        $moro = Airport::factory()->create(['identifier' => 'AYMR']);
        $jacksons = Airport::factory()->create(['identifier' => 'AYPY']);
        Pirep::factory()->create([
            'user_id' => $this->pilot->id, 'state' => PirepState::ACCEPTED,
            'departure_airport_id' => $moro->id, 'arrival_airport_id' => $jacksons->id,
            'flight_time' => 60, 'distance' => 100, 'landing_rate' => -150, 'submitted_at' => '2026-12-01 10:00:00',
        ]);
        Pirep::factory()->create([
            'user_id' => $this->pilot->id, 'state' => PirepState::REVIEW,
            'flight_time' => 30, 'distance' => 50, 'landing_rate' => -250, 'submitted_at' => '2026-12-10 10:00:00',
        ]);
        Pirep::factory()->create(['user_id' => $this->pilot->id, 'state' => PirepState::REJECTED, 'distance' => 999]);

        $this->actingAs($this->viewer)->get("/pilots/{$this->pilot->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Crew/Pilot')
                ->where('isOwn', false)
                ->where('isPrivate', false)
                ->where('pilot.name', 'Russell W')
                ->where('pilot.pilotId', sprintf('BDV%04d', $this->pilot->id))
                ->where('pilot.bio', 'Weekend bush pilot.')
                ->where('pilot.simulator', 'MSFS 2024')
                ->where('pilot.discord', 'russ_flies')
                ->where('pilot.email', null)
                ->missing('pilot.balance')
                ->missing('pilot.api_token')
                ->where('stats.flights', 2)
                ->where('stats.minutes', 90)
                ->where('stats.distance', 150)
                ->where('stats.points', 420)
                ->where('stats.averageLanding', 200)
                ->has('ranks', 5)
                ->has('recentFlights', 2)
                ->where('recentFlights.1.from', 'AYMR')
                ->where('recentFlights.1.to', 'AYPY'));
    }

    public function test_a_private_profile_shows_only_name_and_rank_to_others(): void
    {
        $this->pilot->forceFill(['profile_public' => false])->save();

        $this->actingAs($this->viewer)->get("/pilots/{$this->pilot->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Crew/Pilot')
                ->where('isPrivate', true)
                ->where('pilot.name', 'Russell W')
                ->missing('pilot.bio')
                ->missing('stats')
                ->missing('awards')
                ->missing('recentFlights'));
    }

    public function test_the_pilot_and_admins_still_see_a_private_profile(): void
    {
        $this->pilot->forceFill(['profile_public' => false])->save();
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($this->pilot)->get("/pilots/{$this->pilot->id}")
            ->assertInertia(fn (Assert $page) => $page->where('isOwn', true)->where('isPrivate', false)
                ->where('pilot.email', 'russ@example.com'));
        $this->actingAs($admin)->get("/pilots/{$this->pilot->id}")
            ->assertInertia(fn (Assert $page) => $page->where('isOwn', false)->where('isPrivate', false));
    }

    public function test_profile_redirects_to_the_pilots_own_page(): void
    {
        $this->actingAs($this->pilot)->get('/profile')
            ->assertRedirect("/pilots/{$this->pilot->id}");
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        $this->get("/pilots/{$this->pilot->id}")->assertRedirect();
        $this->assertGuest();
    }
}
