<?php

namespace Tests\Feature\Admin;

use App\Models\Airport;
use App\Models\CommunityJob;
use App\Models\CommunityJobContract;
use App\Models\Enums\CargoType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MissionAdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
        $this->admin->roles()->attach(Role::factory()->create(['role' => 'tour_admin']));
    }

    public function test_lists_the_live_mission_first(): void
    {
        CommunityJob::factory()->create(['name' => 'Old', 'is_published' => true, 'is_completed' => true]);
        CommunityJob::factory()->create(['name' => 'Draft', 'is_published' => false]);
        CommunityJob::factory()->create(['name' => 'Live', 'is_published' => true, 'is_completed' => false]);

        $this->actingAs($this->admin)->get('/admin/missions')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Missions')
                ->where('missions.0.name', 'Live')
                ->where('missions.0.status', 'live')
                ->where('missions.1.status', 'draft')
                ->where('missions.2.status', 'completed'));
    }

    public function test_the_mission_page_has_its_jobs_and_whether_another_is_live(): void
    {
        $mission = CommunityJob::factory()->create(['is_published' => false]);
        CommunityJob::factory()->create(['is_published' => true, 'is_completed' => false]);
        $from = Airport::factory()->create(['identifier' => 'AAAA']);
        $to = Airport::factory()->create(['identifier' => 'BBBB']);
        CommunityJobContract::factory()->create([
            'community_job_id' => $mission->id,
            'dep_airport_id' => $from->id,
            'arr_airport_id' => $to->id,
            'cargo_type' => CargoType::Passenger,
            'pax' => 10,
            'remaining_pax' => 4,
        ]);

        $this->actingAs($this->admin)->get("/admin/missions/{$mission->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/MissionDetails')
                ->where('mission.published', false)
                ->where('jobs.0.from', 'AAAA')
                ->where('jobs.0.kind', 'passenger')
                ->where('jobs.0.qty', 10)
                ->where('jobs.0.remaining', 4)
                ->where('otherMissionLive', true)
                ->where('hubAircraft', []));
    }

    public function test_deleting_a_draft_returns_to_the_list(): void
    {
        $mission = CommunityJob::factory()->create(['is_published' => false]);

        $this->actingAs($this->admin)->delete("/admin/missions/{$mission->id}")
            ->assertRedirect(route('admin.missions'));
        $this->assertModelMissing($mission);
    }
}
