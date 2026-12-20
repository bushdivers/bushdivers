<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ResetPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_valid_token_sets_the_new_password(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post(route('password.reset'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ])->assertRedirect(route('login.index'))->assertSessionHas('success');

        $this->assertTrue(Hash::check('a-new-password', $user->fresh()->password));
    }

    public function test_a_bad_token_is_refused(): void
    {
        $user = User::factory()->create(['password' => bcrypt('old-password')]);

        $this->post(route('password.reset'), [
            'token' => 'not-a-real-token',
            'email' => $user->email,
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ])->assertSessionHas('error', 'Invalid token. Please request a new password reset.');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_a_token_works_only_once(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $body = ['token' => $token, 'email' => $user->email, 'password' => 'a-new-password', 'password_confirmation' => 'a-new-password'];

        $this->post(route('password.reset'), $body)->assertSessionHas('success');
        $this->post(route('password.reset'), [...$body, 'password' => 'another-one', 'password_confirmation' => 'another-one'])
            ->assertSessionHas('error');

        $this->assertTrue(Hash::check('a-new-password', $user->fresh()->password));
    }
}
