<?php

namespace App\Http\Controllers;

use App\Models\DeviceModel;
use App\Models\Product;
use App\Services\CacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request, CacheService $cache): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tier' => ['nullable', 'string', 'max:80'],
        ]);

        $query = trim((string) ($validated['q'] ?? ''));
        $tierSlug = trim((string) ($validated['tier'] ?? ''));
        $qualityTiers = $cache->qualityTiers();

        $matchingModels = collect();
        if ($query !== '') {
            $term = "%{$query}%";
            $matchingModels = DeviceModel::query()
                ->where('is_active', true)
                ->whereHas('brand', fn ($b) => $b->where('is_active', true))
                ->with('brand:id,name,slug')
                ->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', $term));
                })
                ->orderByDesc('is_popular')
                ->orderBy('name')
                ->limit(8)
                ->get();
        }

        $products = Product::query()
            ->where('is_active', true)
            ->with([
                'primaryImage',
                'qualityTier',
                'category',
                'variants' => fn ($q) => $q->where('is_active', true),
            ])
            ->when($query !== '', function ($q) use ($query): void {
                $term = "%{$query}%";
                $q->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('part_code', 'like', $term)
                        ->orWhere('sku', 'like', $term)
                        ->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', $term))
                        ->orWhereHas('deviceModels', function ($m) use ($term): void {
                            $m->where('device_models.name', 'like', $term)
                                ->orWhere('device_model_product.part_code', 'like', $term);
                        });
                });
            })
            ->when($tierSlug !== '', fn ($q) => $q->whereHas('qualityTier', fn ($t) => $t->where('slug', $tierSlug)))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('storefront.search', compact('query', 'tierSlug', 'qualityTiers', 'matchingModels', 'products'));
    }

    public function deviceSuggest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $q = trim((string) ($validated['q'] ?? ''));

        if (mb_strlen($q) < 1) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $term = "%{$q}%";

        $models = DeviceModel::query()
            ->where('is_active', true)
            ->whereHas('brand', fn ($b) => $b->where('is_active', true))
            ->with('brand:id,name,slug')
            ->where(function ($sub) use ($term): void {
                $sub->where('name', 'like', $term)
                    ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', $term));
            })
            ->orderByDesc('is_popular')
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(fn (DeviceModel $model) => [
                'id' => $model->id,
                'name' => $model->name,
                'brand' => $model->brand?->name,
                'url' => route('models.show', [$model->brand, $model]),
            ])
            ->values();

        return response()->json(['success' => true, 'data' => $models]);
    }
}
