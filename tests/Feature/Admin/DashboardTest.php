<?php

namespace Tests\Feature\Admin;

use App\Models\Airport;
use App\Models\Enums\PirepState;
use App\Models\Pirep;
use App\Models\Role;
use App\Models\User;
use App\Services\Admin\AdminDashboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Airport $airport;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-15 12:00:00');
        $this->airport = Airport::factory()->create(['country' => 'Papua New Guinea']);
        $this->admin = User::factory()->create(['is_admin' => true, 'created_at' => '2021-03-01', 'flights' => 10]);
    }

    protected function flight(User $user, string $at, array $extra = []): Pirep
    {
        return Pirep::factory()->create([
            'user_id' => $user->id,
            'departure_airport_id' => $this->airport->id,
            'state' => PirepState::ACCEPTED,
            'block_on_time' => $at,
            'submitted_at' => $at,
            'flight_time' => 90,
            ...$extra,
        ]);
    }

    public function test_summary_compares_with_the_previous_period(): void
    {
        $pilot = User::factory()->create(['created_at' => now()->subDays(3), 'flights' => 0]);
        $this->flight($this->admin, '2026-12-14 10:00:00');
        $this->flight($this->admin, '2026-12-01 10:00:00', ['state' => PirepState::REVIEW, 'submitted_at' => '2026-12-10 10:00:00']);
        $this->flight($pilot, '2026-11-01 10:00:00');
        $this->flight($pilot, '2026-12-14 11:00:00', ['state' => PirepState::REJECTED]);
        // Factories make other users along the way; only $pilot is new.
        User::query()->whereKeyNot($pilot->id)->update(['created_at' => '2021-01-01']);

        $this->actingAs($this->admin)->get('/admin/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('days', 30)
                ->where('summary.flights', 2)
                ->where('summary.flightsBefore', 1)
                ->where('summary.hours', 3)
                ->where('summary.activePilots', 1)
                ->where('summary.newPilots', 1)
                ->where('summary.newPilotsYetToFly', 1)
                ->where('summary.toReview', 1)
                ->where('summary.oldestReviewDays', 5)
                ->where('admin.pirepsToReview', 1)
                ->missing('perDay')
                ->loadDeferredProps(
                    fn (Assert $reload) => $reload
                    ->has('perDay', 30)
                    ->where('perDay.29', ['date' => '2026-12-15', 'flights' => 0])
                    ->where('perDay.28', ['date' => '2026-12-14', 'flights' => 1])
                    ->where('topPilots.0.id', $this->admin->id)
                    ->where('topPilots.0.flights', 2)
                    ->where('countries.0', ['country' => 'Papua New Guinea', 'flights' => 2])
                ));
    }

    public function test_the_period_can_be_7_30_or_90_days(): void
    {
        $this->flight($this->admin, '2026-12-14 10:00:00');
        // The week before the last 7 days.
        $this->flight($this->admin, '2026-12-05 10:00:00');
        $this->flight($this->admin, '2026-10-01 10:00:00');

        $this->actingAs($this->admin)->get('/admin/dashboard?days=7')
            ->assertInertia(fn (Assert $page) => $page
                ->where('days', 7)
                ->where('summary.flights', 1)
                ->where('summary.flightsBefore', 1)
                ->loadDeferredProps(fn (Assert $reload) => $reload->has('perDay', 7)));

        $this->actingAs($this->admin)->get('/admin/dashboard?days=90')
            ->assertInertia(fn (Assert $page) => $page
                ->where('days', 90)
                ->where('summary.flights', 3)
                ->loadDeferredProps(fn (Assert $reload) => $reload->has('perDay', 90)));

        // Anything else is the default month.
        $this->actingAs($this->admin)->get('/admin/dashboard?days=365')
            ->assertInertia(fn (Assert $page) => $page->where('days', 30));
    }

    public function test_simulators_and_tracker_versions_use_each_pilots_latest_flight(): void
    {
        $other = User::factory()->create();
        $this->flight($this->admin, '2026-12-01 10:00:00', ['sim_used' => 'FS2020', 'bt_version' => 'BushDiversTracker/1.1.2.3']);
        $this->flight($this->admin, '2026-12-10 10:00:00', ['sim_used' => 'FS2024', 'bt_version' => 'BushDiversTracker/1.1.2.4']);
        $this->flight($other, '2026-12-10 10:00:00', ['sim_used' => 'FS2024', 'bt_version' => 'BushDiversTracker/1.1.2.10']);

        $dashboard = new AdminDashboard(30);

        $this->assertSame([['label' => 'MSFS 2024', 'pilots' => 2, 'percent' => 100]], $dashboard->simulators());
        $this->assertSame([
            'latest' => '1.1.2.10',
            'versions' => [
                ['label' => '1.1.2.10', 'pilots' => 1, 'percent' => 50],
                ['label' => '1.1.2.4', 'pilots' => 1, 'percent' => 50],
            ],
            'behind' => 1,
        ], $dashboard->trackerVersions());
    }

    public function test_tracker_version_is_read_from_the_user_agent(): void
    {
        $this->assertSame('1.1.2.3', AdminDashboard::trackerVersion('BushDiversTracker/1.1.2.3'));
        $this->assertNull(AdminDashboard::trackerVersion('Manual PIREP'));
        $this->assertNull(AdminDashboard::trackerVersion(null));
    }

    public function test_any_staff_role_with_an_admin_page_can_open_the_dashboard(): void
    {
        $dispatcher = User::factory()->create();
        $dispatcher->roles()->attach(Role::factory()->create(['role' => 'dispatcher']));

        $this->actingAs($dispatcher)->get('/admin/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('admin', null));
    }

    public function test_pilots_and_roles_without_an_admin_page_cannot(): void
    {
        $fleetManager = User::factory()->create();
        $fleetManager->roles()->attach(Role::factory()->create(['role' => 'fleet_manager']));

        $this->actingAs(User::factory()->create())->get('/admin/dashboard')->assertRedirect();
        $this->actingAs($fleetManager)->get('/admin/dashboard')->assertRedirect();
    }
}
