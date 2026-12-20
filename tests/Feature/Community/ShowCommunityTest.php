<?php

namespace Tests\Feature\Community;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\CommunityJob;
use App\Models\CommunityJobContract;
use App\Models\Contract;
use App\Models\Enums\CargoType;
use App\Models\Pirep;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShowCommunityTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Airport $from;
    protected Airport $to;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        // A degree of latitude apart: 60 nm.
        $this->from = Airport::factory()->create(['identifier' => 'AYPY', 'lat' => 0, 'lon' => 150]);
        $this->to = Airport::factory()->create(['identifier' => 'AYMH', 'lat' => 1, 'lon' => 150]);
    }

    protected function job(CommunityJob $mission, array $attrs = []): CommunityJobContract
    {
        return CommunityJobContract::factory()->create([
            'community_job_id' => $mission->id,
            'dep_airport_id' => $this->from->id,
            'arr_airport_id' => $this->to->id,
            ...$attrs,
        ]);
    }

    /** A contract from the job, delivered by `$user`'s flight. */
    protected function deliver(CommunityJobContract $job, User $user, int $qty, CargoType $type = CargoType::Cargo, ?Pirep $pirep = null): Pirep
    {
        $pirep ??= Pirep::factory()->create(['user_id' => $user->id]);
        Contract::factory()->create([
            'community_job_contract_id' => $job->id,
            'dep_airport_id' => $this->from->id,
            'arr_airport_id' => $this->to->id,
            'cargo_type' => $type,
            'cargo_qty' => $qty,
            'is_completed' => true,
            'completed_pirep' => $pirep->id,
            'completed_at' => Carbon::now(),
        ]);

        return $pirep;
    }

    public function test_shows_the_live_mission_with_jobs_and_contributors(): void
    {
        $mission = CommunityJob::factory()->create(['name' => 'Coffee run', 'is_published' => true, 'allow_private' => true]);
        $cargo = $this->job($mission, ['payload' => 1000, 'remaining_payload' => 400]);
        $pax = $this->job($mission, ['cargo_type' => CargoType::Passenger, 'payload' => null, 'remaining_payload' => null, 'pax' => 6, 'remaining_pax' => 0, 'is_completed' => true]);

        $other = User::factory()->create();
        // Me: 400 lb over two flights. Other: 200 lb + 6 pax (1,020 lb) in one flight.
        $this->deliver($cargo, $this->user, 300);
        $this->deliver($cargo, $this->user, 100);
        $flight = $this->deliver($cargo, $other, 200);
        $this->deliver($pax, $other, 6, CargoType::Passenger, $flight);

        $this->actingAs($this->user)->get('/community')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Community/Jobs')
                ->where('mission.name', 'Coffee run')
                ->where('mission.allowPrivate', true)
                ->where('mission.hub', null)
                ->where('lastMission', null)
                ->has('jobs', 2)
                ->where('jobs.0.from.icao', 'AYPY')
                ->where('jobs.0.to.icao', 'AYMH')
                ->where('jobs.0.to.identifier', 'AYMH')
                ->has('jobs.0.to.longest_runway_length')
                ->where('jobs.0.kind', 'cargo')
                ->where('jobs.0.qty', 1000)
                ->where('jobs.0.remaining', 400)
                ->where('jobs.0.distance', 60)
                ->where('jobs.1.kind', 'passenger')
                ->where('jobs.1.qty', 6)
                ->where('jobs.1.completed', true)
                ->where('ferries', [])
                ->has('contributors', 2)
                ->where('contributors.0.pilotId', $other->pilot_id)
                ->where('contributors.0.cargo', 200)
                ->where('contributors.0.pax', 6)
                ->where('contributors.0.flights', 1)
                ->where('contributors.0.isMe', false)
                ->where('contributors.1.rank', 2)
                ->where('contributors.1.cargo', 400)
                ->where('contributors.1.flights', 2)
                ->where('contributors.1.isMe', true));
    }

    public function test_a_hub_mission_lists_its_ferry_flights(): void
    {
        $hub = Airport::factory()->create(['identifier' => 'AYMR', 'lat' => 2, 'lon' => 150, 'is_hub' => true, 'country' => 'PG']);
        $mission = CommunityJob::factory()->create(['is_published' => true, 'hub_airport_id' => $hub->id]);
        $this->job($mission);

        $mine = Aircraft::factory()->create(['registration' => 'P2-AAA', 'owner_id' => 0, 'hub_id' => $hub->id, 'current_airport_id' => $this->from->id, 'is_ferry' => true, 'ferry_user_id' => $this->user->id]);
        Aircraft::factory()->create(['registration' => 'P2-BBB', 'owner_id' => 0, 'hub_id' => $hub->id, 'current_airport_id' => $this->to->id, 'is_ferry' => true]);
        // Already at the hub, not a ferry: not listed.
        Aircraft::factory()->create(['registration' => 'P2-CCC', 'owner_id' => 0, 'hub_id' => $hub->id, 'current_airport_id' => $hub->id]);

        $this->actingAs($this->user)->get('/community')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('mission.hub.icao', 'AYMR')
                ->where('mission.hub.country', 'PG')
                ->has('ferries', 2)
                ->where('ferries.0.registration', 'P2-AAA')
                ->where('ferries.0.location.icao', 'AYPY')
                ->where('ferries.0.distance', 120)
                ->where('ferries.0.pilot.pilotId', $this->user->pilot_id)
                ->where('ferries.0.isMe', true)
                ->where('ferries.1.registration', 'P2-BBB')
                ->where('ferries.1.distance', 60)
                ->where('ferries.1.pilot', null)
                ->where('ferries.1.isMe', false));
    }

    public function test_with_no_live_mission_shows_the_last_one_completed(): void
    {
        $older = CommunityJob::factory()->create(['name' => 'Old', 'is_published' => true, 'is_completed' => true]);
        $older->forceFill(['completed_at' => '2026-10-01 12:00:00'])->save();
        $last = CommunityJob::factory()->create(['name' => 'Recent', 'is_published' => true, 'is_completed' => true]);
        $last->forceFill(['completed_at' => '2026-12-01 12:00:00'])->save();
        $job = $this->job($last);
        $this->deliver($job, $this->user, 100);
        // A draft isn't live.
        CommunityJob::factory()->create(['name' => 'Draft']);

        $this->actingAs($this->user)->get('/community')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Community/Jobs')
                ->where('mission', null)
                ->where('lastMission.name', 'Recent')
                ->where('lastMission.completedAt', '2026-12-01T12:00:00+00:00')
                ->where('lastMission.jobs', 1)
                ->where('lastMission.pilots', 1));
    }

    public function test_with_no_missions_at_all(): void
    {
        $this->actingAs($this->user)->get('/community')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('mission', null)
                ->where('lastMission', null));
    }
}
