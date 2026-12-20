<?php

namespace Tests\Unit\Services\General;

use App\Services\General\HelpLibrary;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Keeps the real help in resources/help honest: every page, related topic
 * and help: link it names must exist, and a page has at most one topic.
 */
class HelpContentTest extends TestCase
{
    /** @return array<int, string> Inertia page names, from resources/js/pages. */
    protected function pages(): array
    {
        $root = resource_path('js/pages/');
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root));
        $pages = [];
        foreach ($files as $file) {
            if ($file->getExtension() === 'vue') {
                $pages[] = Str::of($file->getPathname())->after($root)->beforeLast('.vue')->toString();
            }
        }

        return $pages;
    }

    public function test_the_fallback_topic_exists(): void
    {
        $this->assertArrayHasKey(HelpLibrary::FALLBACK, (new HelpLibrary())->all());
    }

    public function test_every_topic_points_at_things_that_exist(): void
    {
        $topics = (new HelpLibrary())->all();
        $pages = $this->pages();

        foreach ($topics as $slug => $topic) {
            foreach ($topic['pages'] as $pattern) {
                $this->assertNotEmpty(
                    array_filter($pages, fn ($p) => Str::is($pattern, $p)),
                    "help/{$slug}.md names page '{$pattern}', which doesn't exist."
                );
            }
            foreach ($topic['related'] as $related) {
                $this->assertArrayHasKey($related, $topics, "help/{$slug}.md relates to missing topic '{$related}'.");
            }
            $this->assertStringNotContainsString('href="#"', $topic['html'], "help/{$slug}.md links to a route that doesn't exist.");
            preg_match_all('/href="help:([^"]+)"/', $topic['html'], $links);
            foreach ($links[1] as $link) {
                $this->assertArrayHasKey($link, $topics, "help/{$slug}.md links to missing topic '{$link}'.");
            }
        }
    }

    public function test_route_links_name_routes_with_their_parameters(): void
    {
        foreach (glob(resource_path('help/*.md')) as $file) {
            preg_match_all('/\]\(route:([^)\s]+)\)/', (string) file_get_contents($file), $links);
            foreach ($links[1] as $target) {
                [$name, $query] = array_pad(explode('?', $target, 2), 2, '');
                parse_str($query, $params);
                $this->assertTrue(\Illuminate\Support\Facades\Route::has($name), basename($file)." links to unknown route '{$name}'.");
                route($name, $params); // Throws when a required parameter is missing.
            }
        }
    }

    public function test_a_page_has_at_most_one_topic(): void
    {
        $topics = (new HelpLibrary())->all();

        foreach ($this->pages() as $page) {
            $matching = array_keys(array_filter($topics, fn ($t) => Str::is($t['pages'], $page)));
            $this->assertLessThanOrEqual(1, count($matching), "{$page} has more than one topic: ".implode(', ', $matching));
        }
    }
}
