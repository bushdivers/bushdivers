<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['password' => bcrypt('secret-pass')]);
    }

    public function test_the_form_is_shown(): void
    {
        $this->get(route('login.index'))->assertOk();
    }

    public function test_logs_in_and_goes_to_the_dashboard(): void
    {
        $this->post(route('login'), ['email' => $this->user->email, 'password' => 'secret-pass'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($this->user);
    }

    public function test_a_wrong_password_is_refused(): void
    {
        $this->post(route('login'), ['email' => $this->user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => trans('auth.failed')]);

        $this->assertGuest();
    }

    public function test_locks_out_after_five_failed_attempts(): void
    {
        foreach (range(1, 5) as $_) {
            $this->post(route('login'), ['email' => $this->user->email, 'password' => 'wrong']);
        }

        // Even the right password is refused while locked out.
        $this->post(route('login'), ['email' => $this->user->email, 'password' => 'secret-pass'])
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest();
    }
}
