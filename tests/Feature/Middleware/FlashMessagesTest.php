<?php

namespace Tests\Feature\Middleware;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FlashMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_messages_are_sent_once_as_flash_data(): void
    {
        Route::middleware('web')->post('/_flash-test', fn () => redirect()
            ->route('dashboard')
            ->with(['success' => 'Trip saved', 'error' => 'Not that one']));

        $user = User::factory()->create();

        $this->actingAs($user)
            ->followingRedirects()
            ->post('/_flash-test')
            ->assertInertia(fn ($page) => $page
                ->hasFlash('success', 'Trip saved')
                ->hasFlash('error', 'Not that one')
                ->missing('flash'));

        // The next request (a partial reload, say) doesn't send them again.
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertInertia(fn ($page) => $page->missingFlash('success')->missingFlash('error'));
    }
}
