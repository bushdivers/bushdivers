<?php

namespace Tests\Feature\Tours;

use App\Models\Airport;
use App\Models\Fleet;
use App\Models\Tour;
use App\Models\TourAircraft;
use App\Models\TourCheckpoint;
use App\Models\TourCheckpointUser;
use App\Models\TourUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShowToursTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Tour $tour;
    /** @var Airport[] */
    protected array $airports;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();

        // Start, then two checkpoints, each a degree of latitude (60 nm) apart.
        $this->airports = [
            Airport::factory()->create(['identifier' => 'AYPY', 'lat' => 0, 'lon' => 150, 'altitude' => 100, 'longest_runway_length' => 9000, 'longest_runway_surface' => 'A']),
            Airport::factory()->create(['identifier' => 'AYMH', 'lat' => 1, 'lon' => 150, 'altitude' => 5400, 'longest_runway_length' => 3500, 'longest_runway_surface' => 'G']),
            Airport::factory()->create(['identifier' => 'AYMR', 'lat' => 2, 'lon' => 150, 'altitude' => 2000, 'longest_runway_length' => 1800, 'longest_runway_surface' => 'G']),
        ];
        $this->tour = Tour::factory()->create([
            'title' => 'Papua New Guinea',
            'start_airport_id' => $this->airports[0]->id,
            'region' => 'Oceania',
            'difficulty' => 'Hard',
            'tags' => ['STOL strips'],
        ]);
        foreach ([1, 2] as $section) {
            TourCheckpoint::factory()->create([
                'tour_id' => $this->tour->id,
                'section' => $section,
                'checkpoint_airport_id' => $this->airports[$section]->id,
            ]);
        }
    }

    /** Puts a pilot on the tour with the first `$done` legs flown. */
    protected function join(User $user, int $done, string $lastLeg = '2026-12-10 10:00:00'): void
    {
        TourUser::factory()->create([
            'tour_id' => $this->tour->id,
            'user_id' => $user->id,
            'next_airport_id' => $this->airports[min($done + 1, 2)]->id,
            'is_completed' => $done === 2,
        ]);
        foreach ([1, 2] as $section) {
            TourCheckpointUser::factory()->create([
                'tour_id' => $this->tour->id,
                'user_id' => $user->id,
                'section' => $section,
                'checkpoint_airport_id' => $this->airports[$section]->id,
                'is_completed' => $section <= $done,
                'completed_at' => $section <= $done ? $lastLeg : null,
            ]);
        }
    }

    public function test_lists_published_tours_with_their_figures(): void
    {
        Tour::factory()->create(['is_published' => false]);

        $this->actingAs($this->user)->get(route('tours'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tours/Tours')
                ->has('tours', 1)
                ->where('tours.0.title', 'Papua New Guinea')
                ->where('tours.0.region', 'Oceania')
                ->where('tours.0.difficulty', 'Hard')
                ->where('tours.0.tags', ['STOL strips'])
                ->where('tours.0.airports', ['AYPY', 'AYMH', 'AYMR'])
                ->where('tours.0.legs', 2)
                ->where('tours.0.distance', 120)
                ->where('tours.0.pilots', 0)
                ->where('tours.0.mine', null));
    }

    public function test_list_shows_the_pilots_own_progress(): void
    {
        $this->join($this->user, 1);
        $this->join(User::factory()->create(), 2);

        $this->actingAs($this->user)->get(route('tours'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('tours.0.pilots', 2)
                ->where('tours.0.completedBy', 1)
                ->where('tours.0.mine', ['done' => 1, 'completed' => false]));
    }

    public function test_tour_page_shows_the_route_and_figures(): void
    {
        $fleet = Fleet::factory()->create(['name' => 'Twin Otter']);
        TourAircraft::factory()->create(['tour_id' => $this->tour->id, 'fleet_id' => $fleet->id]);

        $this->actingAs($this->user)->get(route('tour.detail', ['id' => $this->tour->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tours/TourDetails')
                ->where('tour.shortestStrip', ['icao' => 'AYMR', 'length' => 1800])
                ->where('tour.highestAirport', ['icao' => 'AYMH', 'altitude' => 5400])
                ->has('stops', 3)
                ->where('stops.0.icao', 'AYPY')
                ->where('stops.0.distance', null)
                ->where('stops.1.distance', 60)
                ->where('stops.1.surface', 'Grass')
                ->where('aircraft.0.name', 'Twin Otter')
                ->where('mine', null));
    }

    public function test_tour_page_ranks_pilots_by_legs_flown_then_who_got_there_first(): void
    {
        $slow = User::factory()->create();
        $fast = User::factory()->create();
        $this->join($slow, 1, '2026-12-12 10:00:00');
        $this->join($fast, 1, '2026-12-11 10:00:00');
        $this->join($this->user, 2);

        $this->actingAs($this->user)->get(route('tour.detail', ['id' => $this->tour->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('pilots.0.pilotId', $this->user->pilot_id)
                ->where('pilots.0.completed', true)
                ->where('pilots.0.isMe', true)
                ->where('pilots.1.pilotId', $fast->pilot_id)
                ->where('pilots.2.pilotId', $slow->pilot_id)
                ->where('pilots.2.rank', 3)
                ->where('mine.rank', 1)
                ->where('mine.done', 2)
                ->where('mine.nextLeg', null));
    }

    public function test_tour_page_gives_the_pilots_next_leg(): void
    {
        $this->join($this->user, 1);

        $this->actingAs($this->user)->get(route('tour.detail', ['id' => $this->tour->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('mine.done', 1)
                ->where('mine.nextLeg', 2)
                ->where('tour.mine', ['done' => 1, 'completed' => false]));
    }

    public function test_unpublished_tour_is_not_found(): void
    {
        $draft = Tour::factory()->create(['is_published' => false]);

        $this->actingAs($this->user)->get(route('tour.detail', ['id' => $draft->id]))
            ->assertNotFound();
    }
}
