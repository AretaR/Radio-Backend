<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NewsProxyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        AppSetting::query()->delete();
    }

    public function test_it_proxies_news_from_the_configured_wordpress_site(): void
    {
        AppSetting::create(['key' => 'wp_site_url', 'value' => 'https://news.example.com', 'type' => 'url']);
        AppSetting::create(['key' => 'news_per_page', 'value' => '10', 'type' => 'integer']);

        Http::fake([
            'https://news.example.com/wp-json/wp/v2/posts*' => Http::response([
                [
                    'id' => 1,
                    'slug' => 'hello-world',
                    'title' => ['rendered' => 'Hello &amp; World'],
                    'excerpt' => ['rendered' => '<p>A short summary</p>'],
                    'content' => ['rendered' => '<p>Full body</p>'],
                    'date' => '2026-01-01T00:00:00',
                    'link' => 'https://news.example.com/hello-world',
                    '_embedded' => [
                        'wp:featuredmedia' => [['source_url' => 'https://news.example.com/image.jpg']],
                        'author' => [['id' => 2, 'name' => 'Jane']],
                        'wp:term' => [[
                            ['id' => 3, 'name' => 'Local News', 'slug' => 'local-news', 'taxonomy' => 'category'],
                        ]],
                    ],
                ],
            ], 200, ['X-WP-Total' => '1', 'X-WP-TotalPages' => '1']),
        ]);

        $response = $this->getJson('/api/v1/news');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', 1)
            ->assertJsonPath('data.0.title', 'Hello & World')
            ->assertJsonPath('data.0.excerpt', 'A short summary')
            ->assertJsonPath('data.0.featured_image', 'https://news.example.com/image.jpg')
            ->assertJsonPath('data.0.author.name', 'Jane')
            ->assertJsonPath('data.0.categories.0.name', 'Local News')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.total_pages', 1);
    }

    public function test_it_returns_an_empty_list_when_no_wordpress_site_is_configured(): void
    {
        $response = $this->getJson('/api/v1/news');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0);

        $this->assertNotNull($response->json('message'));
    }

    public function test_it_treats_the_placeholder_url_as_not_configured(): void
    {
        AppSetting::create([
            'key' => 'wp_site_url',
            'value' => 'https://your-wordpress-site.com',
            'type' => 'url',
        ]);

        $this->getJson('/api/v1/news')
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    public function test_it_fetches_a_single_article_by_slug(): void
    {
        AppSetting::create(['key' => 'wp_site_url', 'value' => 'https://news.example.com', 'type' => 'url']);

        Http::fake([
            'https://news.example.com/wp-json/wp/v2/posts*' => Http::response([
                ['id' => 7, 'slug' => 'budget-2026', 'title' => ['rendered' => 'Budget 2026'], 'excerpt' => ['rendered' => 'Details']],
            ], 200),
        ]);

        $this->getJson('/api/v1/news/budget-2026')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', 7)
            ->assertJsonPath('data.title', 'Budget 2026');
    }

    public function test_it_fetches_a_single_article_by_id(): void
    {
        AppSetting::create(['key' => 'wp_site_url', 'value' => 'https://news.example.com', 'type' => 'url']);

        Http::fake([
            'https://news.example.com/wp-json/wp/v2/posts/42*' => Http::response([
                'id' => 42,
                'slug' => 'by-id',
                'title' => ['rendered' => 'By ID'],
                'excerpt' => ['rendered' => 'Details'],
            ], 200),
        ]);

        $this->getJson('/api/v1/news/42')
            ->assertOk()
            ->assertJsonPath('data.id', 42)
            ->assertJsonPath('data.title', 'By ID');
    }

    public function test_it_returns_not_found_for_a_missing_article(): void
    {
        AppSetting::create(['key' => 'wp_site_url', 'value' => 'https://news.example.com', 'type' => 'url']);

        Http::fake([
            'https://news.example.com/wp-json/wp/v2/posts*' => Http::response([], 200),
        ]);

        $this->getJson('/api/v1/news/does-not-exist')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }
}
