<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use Illuminate\Database\Seeder;

class AppSettingsSeeder extends Seeder
{
    /**
     * Seed application settings that are required in every environment.
     * Existing values are never overwritten, so admin changes are preserved.
     */
    public function run(): void
    {
        foreach ($this->settings() as $setting) {
            AppSetting::firstOrCreate(['key' => $setting['key']], $setting);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function settings(): array
    {
        return [
            // General
            ['key' => 'app_name',           'value' => 'Radio App',          'type' => 'string',  'group' => 'general', 'label' => 'App Name'],
            ['key' => 'app_tagline',         'value' => 'Stream. Listen. Enjoy.', 'type' => 'string', 'group' => 'general', 'label' => 'App Tagline'],
            ['key' => 'wp_site_url',         'value' => 'https://bpa.org.ki', 'type' => 'url', 'group' => 'general', 'label' => 'WordPress Site URL'],
            ['key' => 'news_per_page',       'value' => '20',                 'type' => 'integer', 'group' => 'general', 'label' => 'News Per Page'],

            // Appearance
            ['key' => 'primary_color',       'value' => '#6C63FF',            'type' => 'color',   'group' => 'appearance', 'label' => 'Primary Color'],
            ['key' => 'secondary_color',     'value' => '#FF6584',            'type' => 'color',   'group' => 'appearance', 'label' => 'Secondary Color'],
            ['key' => 'dark_mode_default',   'value' => '1',                  'type' => 'boolean', 'group' => 'appearance', 'label' => 'Default Dark Mode'],

            // Social
            ['key' => 'facebook_url',        'value' => 'https://facebook.com/yourpage',   'type' => 'url', 'group' => 'social', 'label' => 'Facebook URL'],
            ['key' => 'instagram_url',       'value' => 'https://instagram.com/yourpage',  'type' => 'url', 'group' => 'social', 'label' => 'Instagram URL'],
            ['key' => 'twitter_url',         'value' => 'https://twitter.com/yourpage',    'type' => 'url', 'group' => 'social', 'label' => 'Twitter/X URL'],
            ['key' => 'youtube_url',         'value' => '',                               'type' => 'url', 'group' => 'social', 'label' => 'YouTube URL'],

            // Contact
            ['key' => 'contact_email',       'value' => 'contact@yourradio.com',           'type' => 'string', 'group' => 'contact', 'label' => 'Contact Email'],
            ['key' => 'contact_phone',       'value' => '+1 234 567 890',                  'type' => 'string', 'group' => 'contact', 'label' => 'Contact Phone'],
            ['key' => 'contact_address',     'value' => '123 Radio Street, City, Country', 'type' => 'string', 'group' => 'contact', 'label' => 'Address'],
            ['key' => 'contact_whatsapp',    'value' => '+1234567890',                     'type' => 'string', 'group' => 'contact', 'label' => 'WhatsApp Number'],
        ];
    }
}
