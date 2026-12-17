<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeactivatedUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_log_in(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-pass'), 'is_active' => false]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertSessionHasErrors(['email' => trans('auth.deactivated')]);

        $this->assertGuest();
    }

    public function test_an_open_session_is_ended(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $user->is_active = false;
        $user->save();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', trans('auth.deactivated'));
        $this->assertGuest();
    }

    public function test_the_tracker_is_refused(): void
    {
        Sanctum::actingAs(User::factory()->create(['is_active' => false]), ['*']);

        $this->getJson('/api/dispatch')->assertUnauthorized();
    }

    public function test_an_active_member_still_gets_in(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret-pass')]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }
}
