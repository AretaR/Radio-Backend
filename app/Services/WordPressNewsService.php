<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WordPressNewsService
{
    /**
     * How long (seconds) a news response stays cached before refetching WordPress.
     */
    private const CACHE_TTL = 300;

    /**
     * Values that mean "no real WordPress site has been configured yet".
     */
    private const PLACEHOLDER_URLS = [
        'https://your-wordpress-site.com',
        'http://your-wordpress-site.com',
    ];

    /**
     * Fetch a paginated list of posts.
     *
     * @return array{posts: array<int, array<string, mixed>>, page: int, per_page: int, total: int, total_pages: int}
     */
    public function posts(int $page = 1, ?int $perPage = null): array
    {
        $page = max(1, $page);
        $perPage = $this->clampPerPage($perPage ?? $this->defaultPerPage());

        $siteUrl = $this->siteUrl();

        if ($siteUrl === null) {
            return $this->emptyResult($page, $perPage);
        }

        $cacheKey = 'wordpress_news_list_'.md5("{$siteUrl}|{$page}|{$perPage}");

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($siteUrl, $page, $perPage) {
            $response = $this->client()->get($this->endpoint($siteUrl, '/posts'), [
                'page' => $page,
                'per_page' => $perPage,
                '_embed' => 1,
            ]);

            if ($response->failed()) {
                Log::warning('WordPressNewsService: failed to fetch posts', [
                    'site' => $siteUrl,
                    'status' => $response->status(),
                ]);

                return $this->emptyResult($page, $perPage);
            }

            $posts = $response->json();

            if (! is_array($posts)) {
                return $this->emptyResult($page, $perPage);
            }

            return [
                'posts' => array_values(array_map(fn ($post) => $this->normalizePost((array) $post), $posts)),
                'page' => $page,
                'per_page' => $perPage,
                'total' => (int) $response->header('X-WP-Total'),
                'total_pages' => (int) $response->header('X-WP-TotalPages'),
            ];
        });
    }

    /**
     * Fetch a single post by numeric ID or slug.
     *
     * @return array<string, mixed>|null
     */
    public function post(int|string $identifier): ?array
    {
        $siteUrl = $this->siteUrl();

        if ($siteUrl === null) {
            return null;
        }

        $cacheKey = 'wordpress_news_post_'.md5("{$siteUrl}|{$identifier}");

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($siteUrl, $identifier) {
            if (is_numeric($identifier)) {
                $response = $this->client()->get($this->endpoint($siteUrl, "/posts/{$identifier}"), [
                    '_embed' => 1,
                ]);

                if ($response->failed()) {
                    return null;
                }

                $post = $response->json();

                return is_array($post) ? $this->normalizePost($post) : null;
            }

            $response = $this->client()->get($this->endpoint($siteUrl, '/posts'), [
                'slug' => $identifier,
                '_embed' => 1,
            ]);

            if ($response->failed()) {
                return null;
            }

            $posts = $response->json();

            return is_array($posts) && isset($posts[0]) ? $this->normalizePost((array) $posts[0]) : null;
        });
    }

    /**
     * The validated WordPress base URL, or null when it is not configured.
     */
    public function siteUrl(): ?string
    {
        $url = trim((string) AppSetting::get('wp_site_url', ''));

        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $url = rtrim($url, '/');

        if (in_array($url, self::PLACEHOLDER_URLS, true)) {
            return null;
        }

        return $url;
    }

    public function isConfigured(): bool
    {
        return $this->siteUrl() !== null;
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function defaultPerPage(): int
    {
        return $this->clampPerPage((int) AppSetting::get('news_per_page', 20));
    }

    private function clampPerPage(int $perPage): int
    {
        return max(1, min(100, $perPage));
    }

    private function endpoint(string $siteUrl, string $path): string
    {
        $base = str_contains($siteUrl, 'wp-json')
            ? $siteUrl.'/wp/v2'
            : $siteUrl.'/wp-json/wp/v2';

        return $base.$path;
    }

    private function client(): PendingRequest
    {
        return Http::acceptJson()
            ->timeout(10)
            ->connectTimeout(5);
    }

    /**
     * @param  array<string, mixed>  $post
     * @return array<string, mixed>
     */
    private function normalizePost(array $post): array
    {
        $featured = $post['_embedded']['wp:featuredmedia'][0] ?? null;
        $author = $post['_embedded']['author'][0] ?? null;
        $terms = $post['_embedded']['wp:term'] ?? [];

        $categories = collect($terms)
            ->flatten(1)
            ->filter(fn ($term) => is_array($term) && ($term['taxonomy'] ?? null) === 'category')
            ->map(fn ($term) => [
                'id' => $term['id'] ?? null,
                'name' => $this->decode($term['name'] ?? ''),
                'slug' => $term['slug'] ?? null,
            ])
            ->values()
            ->all();

        return [
            'id' => $post['id'] ?? null,
            'slug' => $post['slug'] ?? null,
            'title' => $this->decode($post['title']['rendered'] ?? ''),
            'excerpt' => $this->decode($post['excerpt']['rendered'] ?? ''),
            'content' => $post['content']['rendered'] ?? '',
            'date' => $post['date'] ?? null,
            'modified' => $post['modified'] ?? null,
            'link' => $post['link'] ?? null,
            'featured_image' => is_array($featured) ? ($featured['source_url'] ?? null) : null,
            'author' => is_array($author) && isset($author['name'])
                ? ['id' => $author['id'] ?? null, 'name' => $this->decode($author['name'])]
                : null,
            'categories' => $categories,
        ];
    }

    private function decode(string $html): string
    {
        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * @return array{posts: array<int, array<string, mixed>>, page: int, per_page: int, total: int, total_pages: int}
     */
    private function emptyResult(int $page, int $perPage): array
    {
        return [
            'posts' => [],
            'page' => $page,
            'per_page' => $perPage,
            'total' => 0,
            'total_pages' => 0,
        ];
    }
}
