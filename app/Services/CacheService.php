<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\DeviceModel;
use App\Models\Page;
use App\Models\QualityTier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class CacheService
{
    public const BRANDS_KEY = 'taxonomy.brands_active';

    public const POPULAR_MODELS_KEY = 'taxonomy.popular_models';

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
     * @return Collection<int, Brand>
     */
    public function activeBrandsWithModels(): Collection
    {
        return Cache::remember(self::BRANDS_KEY, now()->addHours(6), function (): Collection {
            return Brand::query()
                ->where('is_active', true)
                ->with(['deviceModels' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('name')])
                ->withCount(['deviceModels' => fn ($q) => $q->where('is_active', true)])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        });
    }

    /**
     * @return Collection<int, DeviceModel>
     */
    public function popularModels(): Collection
    {
        return Cache::remember(self::POPULAR_MODELS_KEY, now()->addHours(6), function (): Collection {
            return DeviceModel::query()
                ->where('is_active', true)
                ->where('is_popular', true)
                ->whereHas('brand', fn ($q) => $q->where('is_active', true))
                ->with('brand:id,name,slug')
                ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->limit(10)
                ->get();
        });
    }

    /**
     * @return Collection<int, Category>
     */
    public function categoriesTree(): Collection
    {
        return Cache::remember(self::CATEGORIES_KEY, now()->addHours(6), function (): Collection {
            $all = Category::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();

            return $this->buildCategoryTree($all);
        });
    }

    /**
     * @return Collection<int, QualityTier>
     */
    public function qualityTiers(): Collection
    {
        return Cache::remember(self::TIERS_KEY, now()->addHours(6), function (): Collection {
            return QualityTier::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        });
    }

    /**
     * @return Collection<int, Banner>
     */
    public function activeBanners(): Collection
    {
        return Cache::remember(self::BANNERS_KEY, now()->addHours(6), function (): Collection {
            $now = now();

            return Banner::query()
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
                ->orderBy('sort_order')
                ->get();
        });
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
        Cache::forget(self::POPULAR_MODELS_KEY);
        Cache::forget(self::CATEGORIES_KEY);
        Cache::forget(self::TIERS_KEY);
        Cache::forget(self::BANNERS_KEY);
        Cache::forget(self::PAGES_KEY);
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return Collection<int, Category>
     */
    private function buildCategoryTree(Collection $categories, ?int $parentId = null): Collection
    {
        return $categories
            ->where('parent_id', $parentId)
            ->values()
            ->each(function (Category $category) use ($categories): void {
                $category->setRelation('children', $this->buildCategoryTree($categories, $category->id));
            });
    }
}
