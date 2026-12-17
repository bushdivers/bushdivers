<?php

namespace Tests\Feature\Admin;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Contract;
use App\Models\Enums\PirepState;
use App\Models\Fleet;
use App\Models\Pirep;
use App\Models\PirepCargo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PirepsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $pilot;
    protected Airport $from;
    protected Airport $to;
    protected Aircraft $aircraft;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 12:00:00');
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->pilot = User::factory()->create(['name' => 'Jet Stream']);
        // About 65 nm apart.
        $this->from = Airport::factory()->create(['identifier' => 'AYMH', 'lat' => -5.826, 'lon' => 144.296]);
        $this->to = Airport::factory()->create(['identifier' => 'AYTA', 'lat' => -5.833, 'lon' => 143.2]);
        $fleet = Fleet::factory()->create(['type' => 'C185', 'cruise_speed' => 140]);
        $this->aircraft = Aircraft::factory()->create(['fleet_id' => $fleet->id, 'registration' => 'P2-BDK']);
    }

    protected function pirep(array $attributes = []): Pirep
    {
        return Pirep::factory()->create([
            'user_id' => $this->pilot->id,
            'aircraft_id' => $this->aircraft->id,
            'departure_airport_id' => $this->from->id,
            'arrival_airport_id' => $this->to->id,
            'state' => PirepState::REVIEW,
            'is_manual' => true,
            'distance' => 68,
            'flight_time' => 48,
            'submitted_at' => now()->subDays(2),
            ...$attributes,
        ]);
    }

    public function test_review_lists_pireps_waiting_oldest_first_with_checks(): void
    {
        $newer = $this->pirep(['submitted_at' => now()->subDay()]);
        $older = $this->pirep(['distance' => 20, 'flight_time' => 6]);
        $this->pirep(['state' => PirepState::ACCEPTED]);
        $contract = Contract::factory()->create(['pax' => 6, 'payload' => 0]);
        PirepCargo::factory()->create(['pirep_id' => $older->id, 'contract_cargo_id' => $contract->id]);
        DB::table('user_accounts')->insert([
            ['user_id' => $this->pilot->id, 'flight_id' => $older->id, 'type' => 1, 'total' => 640],
            ['user_id' => $this->pilot->id, 'flight_id' => $older->id, 'type' => 8, 'total' => -40],
        ]);

        $this->actingAs($this->admin)->get('/admin/pireps')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Pireps')
                ->where('filters', ['view' => 'review', 'search' => ''])
                ->where('toReview', 2)
                ->has('pireps.data', 2)
                ->where('pireps.data.0.id', $older->id)
                ->where('pireps.data.0.from', 'AYMH')
                ->where('pireps.data.0.aircraft.registration', 'P2-BDK')
                ->where('pireps.data.0.load', ['pax' => 6, 'payload' => 0])
                ->where('pireps.data.0.landingRate', null)
                ->where('pireps.data.0.pay', 600)
                ->where('pireps.data.1.pay', 0)
                ->where('pireps.data.0.checks.speed', ['average' => 200, 'cruise' => 140, 'tooFast' => true])
                ->where('pireps.data.0.checks.shortDistance', true)
                ->where('pireps.data.1.id', $newer->id)
                ->where('pireps.data.1.checks.speed.tooFast', false)
                ->where('pireps.data.1.checks.shortDistance', false));
    }

    public function test_all_lists_accepted_too_and_search_finds_by_pilot_or_number(): void
    {
        $accepted = $this->pirep(['state' => PirepState::ACCEPTED, 'submitted_at' => now()]);
        $this->pirep();
        Pirep::factory()->create(['state' => PirepState::ACCEPTED, 'submitted_at' => now()]);

        $this->actingAs($this->admin)->get('/admin/pireps?view=all')
            ->assertInertia(fn (Assert $page) => $page
                ->has('pireps.data', 3)
                ->where('pireps.data.2.state', 'review'));

        $this->actingAs($this->admin)->get('/admin/pireps?view=all&search='.$this->pilot->pilot_id)
            ->assertInertia(fn (Assert $page) => $page->has('pireps.data', 2));

        $this->actingAs($this->admin)->get('/admin/pireps?view=all&search=P-'.substr($accepted->id, 0, 8))
            ->assertInertia(fn (Assert $page) => $page
                ->has('pireps.data', 1)
                ->where('pireps.data.0.id', $accepted->id));
    }

    public function test_approve_older_only_approves_pireps_past_the_age(): void
    {
        $old = $this->pirep(['submitted_at' => now()->subDays(20)]);
        $recent = $this->pirep(['submitted_at' => now()->subDays(3)]);

        $this->actingAs($this->admin)->post('/admin/pireps/approve-older', ['days' => 14])
            ->assertSessionHas('success', 'Approved 1 PIREP');

        $this->assertSame(PirepState::ACCEPTED, (int) $old->fresh()->state);
        $this->assertSame(PirepState::REVIEW, (int) $recent->fresh()->state);
    }

    public function test_approve_older_only_takes_the_offered_ages(): void
    {
        $this->actingAs($this->admin)->post('/admin/pireps/approve-older', ['days' => 1])
            ->assertSessionHasErrors('days');
    }

    public function test_approving_one_pirep_accepts_it(): void
    {
        $pirep = $this->pirep();

        $this->actingAs($this->admin)->post('/pireps/approve', ['pirep_id' => $pirep->id])->assertRedirect();

        $this->assertSame(PirepState::ACCEPTED, (int) $pirep->fresh()->state);
    }

    public function test_approving_leaves_a_pirep_that_is_not_in_review(): void
    {
        $pirep = $this->pirep();
        $pirep->forceFill(['state' => PirepState::REJECTED])->save();

        $this->actingAs($this->admin)->post('/pireps/approve', ['pirep_id' => $pirep->id])
            ->assertSessionHas('error', 'Only a PIREP waiting for review can be approved');
        $this->actingAs($this->admin)->post('/pireps/approve', ['pirep_id' => 'missing'])->assertNotFound();

        $this->assertSame(PirepState::REJECTED, (int) $pirep->fresh()->state);
    }

    public function test_only_admins_can_see_or_approve(): void
    {
        $pirep = $this->pirep(['submitted_at' => now()->subDays(40)]);

        $this->actingAs($this->pilot)->get('/admin/pireps')->assertRedirect();
        $this->actingAs($this->pilot)->post('/admin/pireps/approve-older', ['days' => 30])->assertRedirect();

        $this->assertSame(PirepState::REVIEW, (int) $pirep->fresh()->state);
    }
}
