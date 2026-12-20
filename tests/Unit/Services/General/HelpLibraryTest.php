<?php

namespace Tests\Unit\Services\General;

use App\Services\General\HelpLibrary;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class HelpLibraryTest extends TestCase
{
    protected string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/help-'.Str::random(8);
        File::makeDirectory($this->dir);
        File::put($this->dir.'/getting-started.md', "---\ntitle: Getting started\n---\nWelcome.");
        File::put($this->dir.'/dispatch.md', "---\ntitle: Dispatching\npages: [Dispatch/Dispatch]\nrelated: [trips, missing]\n---\n# Hi\n\nSee [trips](help:trips).\n\n<script>alert(1)</script>");
        File::put($this->dir.'/trips.md', "---\ntitle: Trips\npages: ['Trips/*']\n---\nPlan legs, then [dispatch](route:dispatch). Buy in the [Marketplace](route:marketplace?buyer=user) or [nowhere](route:nope).");
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    public function test_finds_the_topic_for_a_page_including_wildcards(): void
    {
        $help = new HelpLibrary($this->dir);

        $this->assertSame('dispatch', $help->forPage('Dispatch/Dispatch')['slug']);
        $this->assertSame('trips', $help->forPage('Trips/Load')['slug']);
    }

    public function test_falls_back_to_getting_started(): void
    {
        $this->assertSame('getting-started', (new HelpLibrary($this->dir))->forPage('Hq/Overview')['slug']);
    }

    public function test_renders_markdown_without_raw_html_and_lists_related_and_all_topics(): void
    {
        $topic = (new HelpLibrary($this->dir))->present('dispatch');

        $this->assertSame('Dispatching', $topic['title']);
        $this->assertStringContainsString('<h1>Hi</h1>', $topic['html']);
        $this->assertStringContainsString('href="help:trips"', $topic['html']);
        $this->assertStringNotContainsString('<script>', $topic['html']);
        $this->assertSame([['slug' => 'trips', 'title' => 'Trips']], $topic['related']);
        $this->assertSame(['Dispatching', 'Getting started', 'Trips'], array_column($topic['topics'], 'title'));
    }

    public function test_route_links_become_paths(): void
    {
        $html = (new HelpLibrary($this->dir))->present('trips')['html'];

        $this->assertStringContainsString('href="/dispatch"', $html);
        $this->assertStringContainsString('href="/marketplace/user"', $html);
        $this->assertStringContainsString('href="#"', $html);
    }

    public function test_searches_titles_and_text_title_matches_first(): void
    {
        $help = new HelpLibrary($this->dir);

        $this->assertSame(['trips', 'dispatch'], array_column($help->search('TRIPS'), 'slug'));
        $this->assertSame(['trips'], array_column($help->search('plan legs'), 'slug'));
        $this->assertSame([], $help->search('plan nothing'));
        $this->assertSame([], $help->search('  '));
    }

    public function test_an_unknown_topic_is_null(): void
    {
        $this->assertNull((new HelpLibrary($this->dir))->present('nope'));
    }
}
