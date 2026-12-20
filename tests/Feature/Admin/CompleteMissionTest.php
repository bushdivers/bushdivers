<?php

namespace Tests\Feature\Admin;

use App\Models\Airport;
use App\Models\CommunityJob;
use App\Models\CommunityJobContract;
use App\Models\Contract;
use App\Models\Enums\TransactionTypes;
use App\Models\Pirep;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompleteMissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_pays_the_bonus_to_the_pilot_who_delivered_each_contract(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::factory()->create(['role' => 'tour_admin']));
        $from = Airport::factory()->create();
        $to = Airport::factory()->create();

        $mission = CommunityJob::factory()->create(['is_published' => true]);
        $job = CommunityJobContract::factory()->create([
            'community_job_id' => $mission->id,
            'dep_airport_id' => $from->id,
            'arr_airport_id' => $to->id,
        ]);

        $pilot = User::factory()->create();
        $carrier = User::factory()->create();
        $contract = fn (array $attrs) => Contract::factory()->create([
            'community_job_contract_id' => $job->id,
            'dep_airport_id' => $from->id,
            'arr_airport_id' => $to->id,
            'is_shared' => true,
            ...$attrs,
        ]);
        // Delivered: shared contracts end with no user_id.
        $contract(['contract_value' => 1000, 'user_id' => null, 'is_completed' => true,
            'completed_pirep' => Pirep::factory()->create(['user_id' => $pilot->id])->id]);
        // Taken but not delivered: no bonus.
        $contract(['contract_value' => 600, 'user_id' => $carrier->id, 'is_completed' => false]);

        $this->actingAs($admin)->post("/admin/missions/{$mission->id}/complete")
            ->assertSessionHas('success');

        $this->assertDatabaseHas('user_accounts', [
            'user_id' => $pilot->id,
            'type' => TransactionTypes::Bonus,
            'total' => 500,
        ]);
        $this->assertDatabaseMissing('user_accounts', ['user_id' => $carrier->id]);
        $this->assertDatabaseHas('account_ledgers', ['memo' => 'Community Bonus', 'total' => -500]);
        $this->assertDatabaseCount('user_accounts', 1);
    }
}
