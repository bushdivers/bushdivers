<?php

namespace App\Services\General;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\FrontMatter\FrontMatterExtension;
use League\CommonMark\Extension\FrontMatter\Output\RenderedContentWithFrontMatter;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;

/**
 * The in-app help: markdown topics in resources/help, each with front
 * matter naming its title, the Inertia pages it covers and related topics.
 *
 * A page shows the one topic whose `pages` match it, or Getting started.
 * Links to another topic are written `help:slug`; links to a page of the
 * app use its route name, `route:name` or `route:name?param=value`.
 */
class HelpLibrary
{
    public const FALLBACK = 'getting-started';

    /** @var array<string, array{slug: string, title: string, pages: array<int, string>, related: array<int, string>, html: string}>|null */
    protected ?array $topics = null;

    public function __construct(protected ?string $path = null)
    {
        $this->path ??= resource_path('help');
    }

    /**
     * The topic for an Inertia page, or Getting started.
     *
     * @return array<string, mixed>|null
     */
    public function forPage(string $component): ?array
    {
        $topic = collect($this->all())
            ->first(fn (array $t) => Str::is($t['pages'], $component));

        return $this->present($topic['slug'] ?? self::FALLBACK);
    }

    /**
     * A topic by its slug, with its related topics and the list of all
     * topics, as the panel shows it.
     *
     * @return array<string, mixed>|null
     */
    public function present(string $slug): ?array
    {
        $topics = $this->all();
        $topic = $topics[$slug] ?? null;
        if (! $topic) {
            return null;
        }

        $summary = fn (array $t) => ['slug' => $t['slug'], 'title' => $t['title']];

        return [
            'slug' => $topic['slug'],
            'title' => $topic['title'],
            'html' => $topic['html'],
            'related' => collect($topic['related'])
                ->filter(fn (string $s) => isset($topics[$s]))
                ->map(fn (string $s) => $summary($topics[$s]))
                ->values()
                ->all(),
            'topics' => collect($topics)->map($summary)->sortBy('title')->values()->all(),
        ];
    }

    /**
     * Every topic, keyed by slug (the file name).
     *
     * @return array<string, array{slug: string, title: string, pages: array<int, string>, related: array<int, string>, html: string}>
     */
    public function all(): array
    {
        if ($this->topics !== null) {
            return $this->topics;
        }

        $converter = $this->converter();
        $this->topics = [];
        foreach (glob($this->path.'/*.md') ?: [] as $file) {
            $slug = basename($file, '.md');
            $result = $converter->convert((string) file_get_contents($file));
            $meta = $result instanceof RenderedContentWithFrontMatter ? (array) $result->getFrontMatter() : [];

            $this->topics[$slug] = [
                'slug' => $slug,
                'title' => (string) ($meta['title'] ?? Str::headline($slug)),
                'pages' => array_values((array) ($meta['pages'] ?? [])),
                'related' => array_values((array) ($meta['related'] ?? [])),
                'html' => $this->resolveRouteLinks($result->getContent()),
            ];
        }

        return $this->topics;
    }

    /**
     * Topics whose title or text holds every word searched for, title
     * matches first.
     *
     * @return array<int, array{slug: string, title: string}>
     */
    public function search(string $query): array
    {
        $words = preg_split('/\s+/', Str::lower(trim($query)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (! $words) {
            return [];
        }

        $holdsAll = fn (string $text) => Str::containsAll(Str::lower($text), $words);

        return collect($this->all())
            ->filter(fn (array $t) => $holdsAll($t['title'].' '.strip_tags($t['html'])))
            ->sortBy([fn (array $a, array $b) => $holdsAll($b['title']) <=> $holdsAll($a['title']), ['title', 'asc']])
            ->map(fn (array $t) => ['slug' => $t['slug'], 'title' => $t['title']])
            ->values()
            ->all();
    }

    /** `route:name?param=value` links become the route's path. */
    protected function resolveRouteLinks(string $html): string
    {
        return (string) preg_replace_callback('/href="route:([^"]+)"/', function (array $m) {
            $target = html_entity_decode($m[1]);
            [$name, $query] = array_pad(explode('?', $target, 2), 2, '');
            parse_str($query, $params);

            return Route::has($name) ? 'href="'.e(route($name, $params, false)).'"' : 'href="#"';
        }, $html);
    }

    protected function converter(): MarkdownConverter
    {
        $environment = new Environment([
            // The help is ours, but keep it to markdown: no raw HTML.
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'external_link' => [
                'internal_hosts' => [parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost'],
                'open_in_new_window' => true,
                'noopener' => 'external',
                'noreferrer' => 'external',
            ],
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());
        $environment->addExtension(new FrontMatterExtension());
        $environment->addExtension(new ExternalLinkExtension());

        return new MarkdownConverter($environment);
    }
}
