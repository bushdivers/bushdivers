<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RequestPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected const MESSAGE = 'If that email has an account, we\'ve sent a link to reset your password.';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    public function test_known_email_gets_the_neutral_message(): void
    {
        $user = User::factory()->create();

        $this->post('/password', ['email' => $user->email])
            ->assertRedirect(route('login.index'))
            ->assertSessionHas('success', self::MESSAGE);
    }

    public function test_unknown_email_gets_the_same_message(): void
    {
        $this->post('/password', ['email' => 'nobody@example.com'])
            ->assertRedirect(route('login.index'))
            ->assertSessionHas('success', self::MESSAGE)
            ->assertSessionMissing('error');
    }

    public function test_throttled_request_gets_the_same_message(): void
    {
        $user = User::factory()->create();
        $this->post('/password', ['email' => $user->email]);

        $this->post('/password', ['email' => $user->email])
            ->assertRedirect(route('login.index'))
            ->assertSessionHas('success', self::MESSAGE);
    }
}
