<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_signing_out_ends_the_session(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_a_link_cannot_sign_you_out(): void
    {
        $this->actingAs(User::factory()->create())->get('/logout')->assertMethodNotAllowed();

        $this->assertAuthenticated();
    }
}
