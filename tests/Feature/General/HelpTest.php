<?php

namespace Tests\Feature\General;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_the_topic_for_a_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/api/help?page=Dispatch/Dispatch')
            ->assertOk()
            ->assertJsonPath('slug', 'dispatch')
            ->assertJsonStructure(['slug', 'title', 'html', 'related' => [['slug', 'title']], 'topics']);
    }

    public function test_shows_a_topic_by_slug(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/api/help?topic=trips')
            ->assertOk()
            ->assertJsonPath('title', 'Planning a trip');
    }

    public function test_an_unknown_topic_is_not_found(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/help?topic=nope')->assertNotFound();
    }

    public function test_needs_a_page_or_topic(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/help')->assertUnprocessable();
    }

    public function test_searches_topics(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/api/help/search?q=jumpseat')
            ->assertOk()
            ->assertJsonPath('topics.0', ['slug' => 'jumpseat', 'title' => 'Jumpseat']);
    }

    public function test_search_needs_a_query(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/help/search')->assertUnprocessable();
    }

    public function test_guests_are_turned_away(): void
    {
        $this->getJson('/api/help?topic=trips')->assertUnauthorized();
    }
}
