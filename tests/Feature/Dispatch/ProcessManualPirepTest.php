<?php

namespace Tests\Feature\Dispatch;

use App\Models\Pirep;
use App\Models\User;
use Database\Seeders\AirlineFeeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProcessManualPirepTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AirlineFeeSeeder::class);
        $this->user = User::factory()->create();
    }

    public function test_can_submit(): void
    {
        $pirep = Pirep::factory()->inProgress()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this
            ->actingAs($this->user)
            ->postJson(route('pireps.process'), [
                'pirep_id' => $pirep->id,
                'fuel_used' => 30,
                'flight_time_mins' => 120,
                'distance' => 500,
            ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('aircraft', [
            'id' => $pirep->aircraft_id,
            'current_airport_id' => $pirep->arrival_airport_id,
            'last_lat' => $pirep->arrAirport->lat,
            'last_lon' => $pirep->arrAirport->lon,
        ]);

    }

    public function test_submitting_twice_pays_only_once(): void
    {
        $pirep = Pirep::factory()->inProgress()->create([
            'user_id' => $this->user->id,
        ]);
        $data = [
            'pirep_id' => $pirep->id,
            'fuel_used' => 30,
            'flight_time_mins' => 120,
            'distance' => 500,
        ];

        $this->actingAs($this->user)->post(route('pireps.process'), $data)->assertSessionHas('success');
        $pilotLines = DB::table('user_accounts')->where('flight_id', $pirep->id)->count();
        $companyLines = DB::table('account_ledgers')->where('pirep_id', $pirep->id)->count();
        $this->assertGreaterThan(0, $pilotLines + $companyLines);
        $points = $this->user->fresh()->points;

        $this->actingAs($this->user)->post(route('pireps.process'), $data)->assertSessionHas('error');

        $this->assertSame($pilotLines, DB::table('user_accounts')->where('flight_id', $pirep->id)->count());
        $this->assertSame($companyLines, DB::table('account_ledgers')->where('pirep_id', $pirep->id)->count());
        $this->assertEquals($points, $this->user->fresh()->points);
    }

    public function test_fails_if_no_pirep(): void
    {
        $response = $this
            ->actingAs($this->user)
            ->postJson(route('pireps.process'), [
                'pirep_id' => null,
            ]);

        $response->assertStatus(422);

        Pirep::factory()->inProgress()->create([
            'user_id' => $this->user->id,
        ]); // Create a pirep to ensure the test is valid
        $response = $this
            ->actingAs($this->user)
            ->postJson(route('pireps.process'), [
                'pirep_id' => 99999,
            ]);
        $response->assertStatus(422);
    }

    public function test_fails_if_other_users_pirep(): void
    {
        $otherUser = User::factory()->create();
        $pirep = Pirep::factory()->inProgress()->create([
            'user_id' => $otherUser->id,
        ]);

        $response = $this
            ->actingAs($this->user)
            ->postJson(route('pireps.process'), [
                'pirep_id' => $pirep->id,
                'fuel_used' => 30,
                'flight_time_mins' => 120,
                'distance' => 500,
            ]);

        $response->assertSessionHas('error');
    }

    public function test_needs_at_least_a_minute_and_a_mile(): void
    {
        $pirep = Pirep::factory()->inProgress()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this
            ->actingAs($this->user)
            ->postJson(route('pireps.process'), [
                'pirep_id' => $pirep->id,
                'fuel_used' => 0,
                'flight_time_mins' => 0,
                'distance' => 0,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['flight_time_mins', 'distance'])
            ->assertJsonMissingValidationErrors(['fuel_used']);
        $this->assertDatabaseHas('pireps', ['id' => $pirep->id, 'is_manual' => false]);
    }
}
