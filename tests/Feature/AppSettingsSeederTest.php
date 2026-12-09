<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use Database\Seeders\AppSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppSettingsSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        AppSetting::query()->delete();
    }

    public function test_it_seeds_the_wordpress_news_url(): void
    {
        $this->seed(AppSettingsSeeder::class);

        $this->assertSame('https://bpa.org.ki', AppSetting::get('wp_site_url'));
        $this->assertSame(20, AppSetting::get('news_per_page'));
    }

    public function test_it_does_not_overwrite_existing_values(): void
    {
        AppSetting::create([
            'key' => 'wp_site_url',
            'value' => 'https://custom.example.com',
            'type' => 'url',
        ]);

        $this->seed(AppSettingsSeeder::class);

        $this->assertSame('https://custom.example.com', AppSetting::get('wp_site_url'));
    }
}
