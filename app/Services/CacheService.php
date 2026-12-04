<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class CacheService
{
    public const SETTINGS_KEY = 'settings.all';
    public const BRANDS_KEY = 'taxonomy.brands_active';
    public const CATEGORIES_KEY = 'taxonomy.categories_tree';
    public const TIERS_KEY = 'taxonomy.quality_tiers';
    public const BANNERS_KEY = 'storefront.active_banners';
    public const PAGES_KEY = 'storefront.footer_pages';

    /**
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        return Cache::remember(self::SETTINGS_KEY, now()->addHours(24), function (): array {
            $defaults = [
                'site_name' => config('app.name', 'RepairSource B2B'),
                'site_logo' => null,
                'site_favicon' => null,
                'primary_color' => '#0F4C81',
                'secondary_color' => '#1E293B',
                'accent_color' => '#F59E0B',
                'whatsapp_order_number' => env('WHATSAPP_FALLBACK_NUMBER', '919876543210'),
                'contact_email' => '',
                'contact_phone' => '',
                'contact_address' => '',
                'footer_text' => '',
                'social_links' => '{}',
            ];

            $rows = Setting::query()->pluck('value', 'key')->all();

            return array_merge($defaults, $rows);
        });
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return $this->settings()[$key] ?? $default;
    }

    /**
     * @return array<string, string>
     */
    public function cssVariables(): array
    {
        $settings = $this->settings();

        return [
            '--color-primary' => $this->hexToRgbTriplet((string) ($settings['primary_color'] ?? ''), '15 76 129'),
            '--color-secondary' => $this->hexToRgbTriplet((string) ($settings['secondary_color'] ?? ''), '30 41 59'),
            '--color-accent' => $this->hexToRgbTriplet((string) ($settings['accent_color'] ?? ''), '245 158 11'),
            '--color-surface' => '248 250 252',
            '--color-ink' => '15 23 42',
        ];
    }

    public function forgetSettings(): void
    {
        Cache::forget(self::SETTINGS_KEY);
    }

    public function forgetTaxonomy(): void
    {
        Cache::forget(self::BRANDS_KEY);
        Cache::forget(self::CATEGORIES_KEY);
        Cache::forget(self::TIERS_KEY);
        Cache::forget(self::BANNERS_KEY);
        Cache::forget(self::PAGES_KEY);
    }

    private function hexToRgbTriplet(string $hex, string $fallback): string
    {
        if (! preg_match('/^#([0-9A-Fa-f]{6})$/', trim($hex), $matches)) {
            return $fallback;
        }

        $int = hexdec($matches[1]);
        $r = ($int >> 16) & 255;
        $g = ($int >> 8) & 255;
        $b = $int & 255;

        return "{$r} {$g} {$b}";
    }
}
