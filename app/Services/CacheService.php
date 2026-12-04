<?php

namespace App\Services;

use App\Models\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class CacheService
{
    public const BRANDS_KEY = 'taxonomy.brands_active';
    public const CATEGORIES_KEY = 'taxonomy.categories_tree';
    public const TIERS_KEY = 'taxonomy.quality_tiers';
    public const BANNERS_KEY = 'storefront.active_banners';
    public const PAGES_KEY = 'storefront.footer_pages';

    public function __construct(private readonly SettingsService $settingsService) {}

    /**
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        return $this->settingsService->all();
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return $this->settingsService->get($key, $default);
    }

    /**
     * @return array<string, string>
     */
    public function cssVariables(): array
    {
        return $this->settingsService->cssVariables();
    }

    public function forgetSettings(): void
    {
        $this->settingsService->clear();
    }

    /**
     * @return Collection<int, Page>
     */
    public function footerPages(): Collection
    {
        return Cache::remember(self::PAGES_KEY, now()->addHours(6), function (): Collection {
            return Page::query()
                ->where('is_published', true)
                ->orderBy('id')
                ->get(['id', 'title', 'slug']);
        });
    }

    public function forgetTaxonomy(): void
    {
        Cache::forget(self::BRANDS_KEY);
        Cache::forget(self::CATEGORIES_KEY);
        Cache::forget(self::TIERS_KEY);
        Cache::forget(self::BANNERS_KEY);
        Cache::forget(self::PAGES_KEY);
    }
}
