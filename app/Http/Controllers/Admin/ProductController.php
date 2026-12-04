<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Requests\Admin\ProductVariantRequest;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\QualityTier;
use App\Services\CacheService;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $images,
        private readonly CacheService $cache,
    ) {}

    public function index(Request $request): View
    {
        $categories = $this->categoryOptions();
        $tiers = QualityTier::query()->orderBy('sort_order')->pluck('name', 'id');

        $products = Product::query()
            ->with(['category', 'qualityTier', 'primaryImage'])
            ->withCount(['variants', 'deviceModels'])
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%' . $request->string('q')->trim() . '%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('part_code', 'like', $term)
                        ->orWhere('sku', 'like', $term)
                        ->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', $term));
                });
            })
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('quality_tier_id'), fn ($q) => $q->where('quality_tier_id', $request->integer('quality_tier_id')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.products.index', compact('products', 'categories', 'tiers'));
    }

    public function create(): View
    {
        return view('admin.products.form', array_merge(
            ['product' => new Product(['min_order_qty' => 1, 'is_active' => true, 'stock' => 0, 'price' => 0])],
            $this->formLookups()
        ));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = DB::transaction(function () use ($request): Product {
            $data = $this->extractProductData($request);
            $product = Product::create($data);

            $this->syncDeviceModels($product, $request);
            $this->storeUploadedImages($product, $request);

            return $product;
        });

        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.products.edit', $product)->with('status', 'Product created successfully.');
    }

    public function edit(Product $product): View
    {
        $product->load(['images', 'deviceModels', 'variants.attributeValues.attribute']);

        return view('admin.products.form', array_merge(
            ['product' => $product],
            $this->formLookups()
        ));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        DB::transaction(function () use ($request, $product): void {
            $data = $this->extractProductData($request, $product);
            $product->update($data);

            $this->syncDeviceModels($product, $request);
            $this->storeUploadedImages($product, $request);
        });

        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.products.edit', $product)->with('status', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orderItems()->exists()) {
            $product->update(['is_active' => false]);
            $this->cache->forgetTaxonomy();

            return redirect()->route('admin.products.index')
                ->with('status', 'Product has existing orders and was deactivated instead of permanently deleted.');
        }

        foreach ($product->images as $image) {
            $this->images->delete($image->path);
        }
        $product->delete();
        $this->cache->forgetTaxonomy();

        return redirect()->route('admin.products.index')->with('status', 'Product deleted.');
    }

    public function setPrimaryImage(Product $product, ProductImage $image): RedirectResponse
    {
        if ($image->product_id !== $product->id) {
            abort(404);
        }

        DB::transaction(function () use ($product, $image): void {
            $product->images()->update(['is_primary' => false]);
            $image->update(['is_primary' => true]);
        });

        return back()->with('status', 'Primary image updated.');
    }

    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        if ($image->product_id !== $product->id) {
            abort(404);
        }

        $wasPrimary = $image->is_primary;
        $this->images->delete($image->path);
        $image->delete();

        if ($wasPrimary) {
            $next = $product->images()->orderBy('sort_order')->first();
            $next?->update(['is_primary' => true]);
        }

        return back()->with('status', 'Image deleted.');
    }

    public function storeVariant(ProductVariantRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        $valueIds = array_values(array_unique(array_map('intval', $data['attribute_value_ids'])));
        $combinationKey = ProductVariant::buildCombinationKey($valueIds);

        if ($product->variants()->where('combination_key', $combinationKey)->exists()) {
            return back()->withErrors(['attribute_value_ids' => 'A variant with this exact attribute combination already exists.']);
        }

        DB::transaction(function () use ($product, $data, $valueIds, $combinationKey, $request): void {
            $label = $this->buildVariantLabel($valueIds);
            $variant = $product->variants()->create([
                'sku' => $data['sku'],
                'combination_key' => $combinationKey,
                'label' => $label,
                'price' => $data['price'],
                'stock' => $data['stock'],
                'is_active' => $request->boolean('is_active', true),
            ]);
            $variant->attributeValues()->sync($valueIds);
            $product->update(['has_variants' => true, 'sku' => null]);
        });

        return back()->with('status', 'Variant added.');
    }

    public function updateVariant(ProductVariantRequest $request, Product $product, ProductVariant $variant): RedirectResponse
    {
        if ($variant->product_id !== $product->id) {
            abort(404);
        }

        $data = $request->validated();
        $valueIds = array_values(array_unique(array_map('intval', $data['attribute_value_ids'])));
        $combinationKey = ProductVariant::buildCombinationKey($valueIds);

        $duplicate = $product->variants()
            ->where('combination_key', $combinationKey)
            ->whereKeyNot($variant->id)
            ->exists();

        if ($duplicate) {
            return back()->withErrors(['attribute_value_ids' => 'Another variant on this product already uses this attribute combination.']);
        }

        DB::transaction(function () use ($variant, $data, $valueIds, $combinationKey, $request): void {
            $variant->update([
                'sku' => $data['sku'],
                'combination_key' => $combinationKey,
                'label' => $this->buildVariantLabel($valueIds),
                'price' => $data['price'],
                'stock' => $data['stock'],
                'is_active' => $request->boolean('is_active'),
            ]);
            $variant->attributeValues()->sync($valueIds);
        });

        return back()->with('status', 'Variant updated.');
    }

    public function destroyVariant(Product $product, ProductVariant $variant): RedirectResponse
    {
        if ($variant->product_id !== $product->id) {
            abort(404);
        }

        if ($variant->orderItems()->exists()) {
            $variant->update(['is_active' => false]);

            return back()->with('status', 'Variant has existing orders and was deactivated instead of deleted.');
        }

        DB::transaction(function () use ($product, $variant): void {
            $variant->attributeValues()->detach();
            $variant->delete();

            if (! $product->variants()->exists()) {
                $product->update(['has_variants' => false]);
            }
        });

        return back()->with('status', 'Variant deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function extractProductData(ProductRequest $request, ?Product $product = null): array
    {
        $data = $request->validated();
        $hasVariants = $product?->variants()->exists() ? true : $request->boolean('has_variants');

        return [
            'category_id' => $data['category_id'],
            'quality_tier_id' => $data['quality_tier_id'],
            'name' => $data['name'],
            'slug' => filled($data['slug'] ?? null) ? Str::slug($data['slug']) : Str::slug($data['name']) . '-' . Str::lower(Str::random(4)),
            'part_code' => strtoupper(trim($data['part_code'])),
            'sku' => $hasVariants ? null : (filled($data['sku'] ?? null) ? trim($data['sku']) : null),
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'stock' => $hasVariants ? 0 : (int) $data['stock'],
            'min_order_qty' => (int) $data['min_order_qty'],
            'max_order_qty' => filled($data['max_order_qty'] ?? null) ? (int) $data['max_order_qty'] : null,
            'qty_step' => filled($data['qty_step'] ?? null) ? (int) $data['qty_step'] : null,
            'has_variants' => $hasVariants,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function syncDeviceModels(Product $product, ProductRequest $request): void
    {
        $modelIds = array_map('intval', $request->input('device_models', []));
        $partCodes = $request->input('device_part_codes', []);
        $sync = [];

        foreach ($modelIds as $modelId) {
            $code = isset($partCodes[$modelId]) ? trim((string) $partCodes[$modelId]) : '';
            $sync[$modelId] = ['part_code' => $code !== '' ? strtoupper($code) : null];
        }

        $product->deviceModels()->sync($sync);
    }

    private function storeUploadedImages(Product $product, ProductRequest $request): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        $hasPrimary = $product->images()->where('is_primary', true)->exists();
        $nextSort = ((int) $product->images()->max('sort_order')) + 1;

        foreach ($request->file('images') as $index => $file) {
            $path = $this->images->store($file, 'products');
            $product->images()->create([
                'path' => $path,
                'alt_text' => $product->name,
                'sort_order' => $nextSort + $index,
                'is_primary' => ! $hasPrimary && $index === 0,
            ]);
        }
    }

    /**
     * @param  array<int, int>  $valueIds
     */
    private function buildVariantLabel(array $valueIds): string
    {
        return AttributeValue::query()
            ->with('attribute')
            ->whereIn('id', $valueIds)
            ->get()
            ->sortBy(fn (AttributeValue $val) => $val->attribute?->sort_order ?? 0)
            ->pluck('value')
            ->implode(' / ');
    }

    /**
     * @return array<string, mixed>
     */
    private function formLookups(): array
    {
        return [
            'categories' => $this->categoryOptions(),
            'tiers' => QualityTier::query()->orderBy('sort_order')->pluck('name', 'id'),
            'brands' => Brand::query()->with(['deviceModels' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
            'attributes' => Attribute::query()->with('values')->orderBy('sort_order')->get(),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function categoryOptions(): array
    {
        $all = Category::query()->orderBy('sort_order')->orderBy('name')->get();

        return $this->flattenCategoryOptions($all);
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return array<int, string>
     */
    private function flattenCategoryOptions(Collection $categories, ?int $parentId = null, int $depth = 0): array
    {
        $options = [];
        $prefix = $depth > 0 ? str_repeat('— ', $depth) : '';

        foreach ($categories->where('parent_id', $parentId) as $cat) {
            $options[$cat->id] = $prefix . $cat->name;
            $options += $this->flattenCategoryOptions($categories, $cat->id, $depth + 1);
        }

        return $options;
    }
}
