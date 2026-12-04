<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    public const CACHE_KEY = 'settings.all';

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addHours(24), function (): array {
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

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    /**
     * @return array<string, string>
     */
    public function socialLinks(): array
    {
        $decoded = json_decode((string) $this->get('social_links', '{}'), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, string>
     */
    public function cssVariables(): array
    {
        $settings = $this->all();

        return [
            '--color-primary' => $this->hexToRgbTriplet((string) ($settings['primary_color'] ?? ''), '15 76 129'),
            '--color-secondary' => $this->hexToRgbTriplet((string) ($settings['secondary_color'] ?? ''), '30 41 59'),
            '--color-accent' => $this->hexToRgbTriplet((string) ($settings['accent_color'] ?? ''), '245 158 11'),
            '--color-surface' => '248 250 252',
            '--color-ink' => '15 23 42',
        ];
    }

    public function clear(): void
    {
        Cache::forget(self::CACHE_KEY);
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
