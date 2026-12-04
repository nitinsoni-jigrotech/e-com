<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\DeviceModel;
use App\Services\CacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(private readonly CacheService $cache) {}

    public function brands(): View
    {
        $brands = $this->cache->activeBrandsWithModels();

        return view('storefront.brands.index', compact('brands'));
    }

    public function brand(Brand $brand): View
    {
        if (! $brand->is_active) {
            abort(404);
        }

        $models = $brand->deviceModels()
            ->where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderByDesc('is_popular')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('storefront.brands.show', compact('brand', 'models'));
    }

    public function model(Request $request, Brand $brand, DeviceModel $deviceModel): View
    {
        $model = $deviceModel;
        if (! $brand->is_active || ! $model->is_active || $model->brand_id !== $brand->id) {
            abort(404);
        }

        $categorySlug = $request->string('category')->trim()->toString();
        $tierSlug = $request->string('tier')->trim()->toString();

        $categoriesTree = $this->cache->categoriesTree();
        $flatCategories = $this->flattenCategories($categoriesTree);
        $qualityTiers = $this->cache->qualityTiers();

        $selectedCategoryIds = [];
        if ($categorySlug !== '') {
            $matchedCategory = $this->findCategoryBySlug($categoriesTree, $categorySlug);
            if ($matchedCategory) {
                $selectedCategoryIds = $this->collectDescendantIds($matchedCategory);
            }
        }

        $products = $model->products()
            ->where('products.is_active', true)
            ->with([
                'primaryImage',
                'qualityTier',
                'category',
                'variants' => fn ($q) => $q->where('is_active', true),
            ])
            ->when($selectedCategoryIds !== [], fn ($q) => $q->whereIn('products.category_id', $selectedCategoryIds))
            ->when($tierSlug !== '', fn ($q) => $q->whereHas('qualityTier', fn ($t) => $t->where('slug', $tierSlug)))
            ->orderBy('products.name')
            ->paginate(12)
            ->withQueryString();

        return view('storefront.models.show', compact(
            'brand',
            'model',
            'products',
            'flatCategories',
            'qualityTiers',
            'categorySlug',
            'tierSlug',
        ));
    }

    /**
     * @param  Collection<int, Category>  $tree
     * @return Collection<int, Category>
     */
    private function flattenCategories(Collection $tree): Collection
    {
        $list = collect();
        foreach ($tree as $node) {
            $list->push($node);
            if ($node->relationLoaded('children') && $node->children->isNotEmpty()) {
                $list = $list->merge($this->flattenCategories($node->children));
            }
        }

        return $list;
    }

    /**
     * @param  Collection<int, Category>  $tree
     */
    private function findCategoryBySlug(Collection $tree, string $slug): ?Category
    {
        foreach ($tree as $node) {
            if ($node->slug === $slug) {
                return $node;
            }
            if ($node->relationLoaded('children')) {
                $found = $this->findCategoryBySlug($node->children, $slug);
                if ($found) {
                    return $found;
                }
            }
        }

        return null;
    }

    /**
     * @return list<int>
     */
    private function collectDescendantIds(Category $category): array
    {
        $ids = [$category->id];
        if ($category->relationLoaded('children')) {
            foreach ($category->children as $child) {
                $ids = array_merge($ids, $this->collectDescendantIds($child));
            }
        }

        return $ids;
    }
}
