<?php

namespace Tests\Feature\General;

use App\Models\Airport;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActiveFlightTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Airport $from;

    protected Airport $to;

    protected function setUp(): void
    {
        parent::setUp();
        $this->from = Airport::factory()->hub()->create(['identifier' => 'AYPY']);
        $this->to = Airport::factory()->create(['identifier' => 'AYMH']);
        $this->user = User::factory()->create(['current_airport_id' => $this->from->id]);
    }

    protected function flight(int $state): void
    {
        Pirep::factory()->create([
            'user_id' => $this->user->id,
            'state' => $state,
            'departure_airport_id' => $this->from->id,
            'arrival_airport_id' => $this->to->id,
        ]);
    }

    public function test_is_null_without_a_flight(): void
    {
        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('activeFlight', null));
    }

    public function test_shows_a_filed_flight(): void
    {
        $this->flight(PirepState::DISPATCH);

        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('activeFlight', ['state' => 'filed', 'from' => 'AYPY', 'to' => 'AYMH']));
    }

    public function test_shows_a_flight_in_the_air(): void
    {
        $this->flight(PirepState::IN_PROGRESS);

        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('activeFlight.state', 'flying'));
    }

    public function test_leaves_out_flights_in_review_or_done(): void
    {
        $this->flight(PirepState::REVIEW);
        $this->flight(PirepState::ACCEPTED);

        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->where('activeFlight', null));
    }
}
