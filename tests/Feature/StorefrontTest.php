<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\DeviceModel;
use App\Models\Product;
use App\Models\User;
use App\Services\CacheService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use DatabaseTransactions;

    public function test_home_page_renders_hero_brands_models_banners_and_tiers(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Quick Device Selector')
            ->assertSee('Apple')
            ->assertSee('iPhone 13')
            ->assertSee('OG Grade')
            ->assertSee('OG Grade & OLED Bulk Restock');
    }

    public function test_brands_and_model_pages_render_with_category_and_tier_filters_without_n_plus_one(): void
    {
        $brand = Brand::where('slug', 'apple')->firstOrFail();
        $model = DeviceModel::where('brand_id', $brand->id)->where('slug', 'iphone-13')->firstOrFail();
        $otherBrand = Brand::where('slug', 'samsung')->firstOrFail();
        $parentCategory = Category::where('slug', 'displays-screens')->firstOrFail();

        $this->get(route('brands.index'))->assertOk()->assertSee('Apple');
        $this->get(route('brands.show', $brand))->assertOk()->assertSee('iPhone 13');

        // Mismatched brand/model slug must 404
        $this->get(route('models.show', [$otherBrand, $model]))->assertNotFound();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('models.show', [$brand, $model, 'category' => $parentCategory->slug, 'tier' => 'og-grade']))
            ->assertOk()
            ->assertSee('iPhone 13 OLED Display Assembly')
            ->assertSee('Min order: 2 pcs');

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan(20, $queryCount, "Expected bounded eager-loaded queries, got {$queryCount}.");
    }

    public function test_product_detail_renders_variants_warranty_qty_rules_and_compatible_devices(): void
    {
        $variantProduct = Product::where('has_variants', true)->firstOrFail();
        $simpleProduct = Product::where('has_variants', false)->firstOrFail();

        $this->get(route('products.show', $variantProduct))
            ->assertOk()
            ->assertSee($variantProduct->name)
            ->assertSee($variantProduct->qualityTier->warranty_text)
            ->assertSee("Min order: {$variantProduct->min_order_qty} pcs")
            ->assertSee('Compatible Device Models');

        $this->get(route('products.show', $simpleProduct))
            ->assertOk()
            ->assertSee($simpleProduct->name)
            ->assertSee($simpleProduct->sku);

        $inactive = Product::factory()->create(['is_active' => false]);
        $this->get(route('products.show', $inactive))->assertNotFound();
    }

    public function test_search_and_device_autocomplete_api_work_across_names_models_and_codes(): void
    {
        $this->get(route('search', ['q' => 'APL-13-DSP-OG']))
            ->assertOk()
            ->assertSee('iPhone 13 OLED Display Assembly');

        $this->get(route('search', ['q' => 'Galaxy S24 Ultra']))
            ->assertOk()
            ->assertSee('Galaxy S24 Ultra');

        $this->getJson(route('api.device-search', ['q' => 'iPhone']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['name' => 'iPhone 13']);

        $this->getJson(route('api.device-search', ['q' => str_repeat('a', 100)]))
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_taxonomy_file_cache_invalidates_on_admin_brand_update(): void
    {
        $cache = app(CacheService::class);
        $cache->activeBrandsWithModels();
        $this->assertTrue(Cache::has(CacheService::BRANDS_KEY));

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $brand = Brand::firstOrFail();

        $this->actingAs($admin)->put(route('admin.brands.update', $brand), [
            'name' => $brand->name,
            'slug' => $brand->slug,
            'sort_order' => $brand->sort_order,
            'is_active' => 1,
        ])->assertRedirect(route('admin.brands.index'));

        $this->assertFalse(Cache::has(CacheService::BRANDS_KEY));
    }
}
