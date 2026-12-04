<?php

namespace Tests\Feature;

use App\Models\AttributeValue;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\DeviceModel;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\Product;
use App\Models\QualityTier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_and_non_admin_gets_forbidden(): void
    {
        $this->get('/admin')->assertRedirect('/login');

        $customer = User::where('email', 'customer@example.com')->firstOrFail();

        $this->actingAs($customer)
            ->get('/admin')
            ->assertForbidden();

        $this->actingAs($customer)
            ->get('/admin/orders')
            ->assertForbidden();
    }

    public function test_seeded_admin_can_login_and_access_all_admin_pages_with_200(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);
        $response->assertRedirect(route('admin.dashboard', absolute: false));
        $this->assertAuthenticated();

        $brand = Brand::firstOrFail();
        $model = DeviceModel::firstOrFail();
        $category = Category::firstOrFail();
        $tier = QualityTier::firstOrFail();
        $product = Product::where('has_variants', true)->firstOrFail();
        $coupon = Coupon::firstOrFail();
        $banner = Banner::firstOrFail();
        $page = Page::firstOrFail();
        $order = Order::factory()->create();
        OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id]);

        $urls = [
            route('admin.dashboard'),
            route('admin.brands.index'),
            route('admin.brands.create'),
            route('admin.brands.edit', $brand),
            route('admin.models.index'),
            route('admin.models.create'),
            route('admin.models.edit', $model),
            route('admin.categories.index'),
            route('admin.categories.create'),
            route('admin.categories.edit', $category),
            route('admin.quality-tiers.index'),
            route('admin.quality-tiers.create'),
            route('admin.quality-tiers.edit', $tier),
            route('admin.attributes.index'),
            route('admin.products.index'),
            route('admin.products.create'),
            route('admin.products.edit', $product),
            route('admin.inventory.index'),
            route('admin.orders.index'),
            route('admin.orders.show', $order),
            route('admin.coupons.index'),
            route('admin.coupons.create'),
            route('admin.coupons.edit', $coupon),
            route('admin.banners.index'),
            route('admin.banners.create'),
            route('admin.banners.edit', $banner),
            route('admin.pages.index'),
            route('admin.pages.create'),
            route('admin.pages.edit', $page),
            route('admin.settings.edit'),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_category_cycle_and_orphan_delete_are_blocked(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $root = Category::whereNull('parent_id')->whereHas('children')->firstOrFail();
        $child = $root->children()->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.categories.update', $root), [
                'parent_id' => $child->id,
                'name' => $root->name,
                'slug' => $root->slug,
                'sort_order' => 0,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $root))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $root->id]);
    }

    public function test_inventory_quick_update_works_for_simple_and_variant_products(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $simple = Product::where('has_variants', false)->firstOrFail();
        $variantProduct = Product::where('has_variants', true)->firstOrFail();
        $variant = $variantProduct->variants()->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.inventory.update', $simple), [
                'price' => 999.50,
                'stock' => 77,
            ])
            ->assertRedirect();

        $this->assertSame('999.50', $simple->fresh()->price);
        $this->assertSame(77, $simple->fresh()->stock);

        $this->actingAs($admin)
            ->patch(route('admin.inventory.update', $variantProduct), [
                'variant_id' => $variant->id,
                'price' => 1450.00,
                'stock' => 33,
            ])
            ->assertRedirect();

        $this->assertSame('1450.00', $variant->fresh()->price);
        $this->assertSame(33, $variant->fresh()->stock);
    }

    public function test_order_status_transitions_restore_stock_and_render_whatsapp_link(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $product = Product::where('has_variants', false)->firstOrFail();
        $initialStock = $product->stock;

        $order = Order::factory()->create([
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_UNPAID,
            'customer_phone' => '9811223344',
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'qty' => 3,
        ]);

        // Invalid jump pending -> delivered must fail
        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_DELIVERED])
            ->assertSessionHasErrors('status');

        // Valid transition pending -> confirmed
        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_CONFIRMED, 'note' => 'Verified'])
            ->assertRedirect();
        $this->assertSame(Order::STATUS_CONFIRMED, $order->fresh()->status);

        // Cancel from confirmed restores stock
        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_CANCELLED, 'note' => 'Buyer cancelled'])
            ->assertRedirect();
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame($initialStock + 3, $product->fresh()->stock);

        // Payment toggle & WhatsApp button presence
        $this->actingAs($admin)
            ->patch(route('admin.orders.payment', $order), ['payment_status' => Order::PAYMENT_PAID, 'payment_note' => 'UTR123'])
            ->assertRedirect();
        $this->assertSame(Order::PAYMENT_PAID, $order->fresh()->payment_status);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('https://wa.me/919811223344?text=', false)
            ->assertSee('Send update on WhatsApp');
    }

    public function test_cms_page_sanitizes_script_tags(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.pages.store'), [
                'title' => 'Warranty Guide',
                'slug' => 'warranty-guide',
                'content' => '<p>Safe text</p><script>alert(1)</script><a href="javascript:alert(2)">Bad</a>',
                'is_published' => 1,
            ])
            ->assertRedirect(route('admin.pages.index'));

        $page = Page::where('slug', 'warranty-guide')->firstOrFail();
        $this->assertStringContainsString('<p>Safe text</p>', $page->content);
        $this->assertStringNotContainsString('<script>', $page->content);
        $this->assertStringNotContainsString('javascript:', $page->content);
    }

    public function test_product_create_with_multi_images_devices_and_variants(): void
    {
        Storage::fake('public');
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $category = Category::firstOrFail();
        $tier = QualityTier::firstOrFail();
        $models = DeviceModel::take(2)->get();
        $attrValue = AttributeValue::firstOrFail();

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'quality_tier_id' => $tier->id,
            'name' => 'Test Display Assembly',
            'part_code' => 'TST-001',
            'sku' => 'TST-SKU-1',
            'price' => 2500,
            'stock' => 20,
            'min_order_qty' => 2,
            'max_order_qty' => 50,
            'qty_step' => 2,
            'is_active' => 1,
            'images' => [
                UploadedFile::fake()->createWithContent('a.png', $pngBytes),
                UploadedFile::fake()->createWithContent('b.png', $pngBytes),
            ],
            'device_models' => $models->pluck('id')->all(),
            'device_part_codes' => [$models[0]->id => 'MOD-001'],
        ])->assertRedirect();

        $product = Product::where('part_code', 'TST-001')->firstOrFail();
        $this->assertCount(2, $product->images);
        $this->assertCount(2, $product->deviceModels);
        $this->assertSame('MOD-001', $product->deviceModels->firstWhere('id', $models[0]->id)->pivot->part_code);

        $this->actingAs($admin)->post(route('admin.products.variants.store', $product), [
            'sku' => 'TST-VAR-1',
            'price' => 2600,
            'stock' => 15,
            'is_active' => 1,
            'attribute_value_ids' => [$attrValue->id],
        ])->assertRedirect();

        $this->assertTrue($product->fresh()->has_variants);
        $this->assertCount(1, $product->fresh()->variants);

        // Duplicate attribute combination must fail
        $this->actingAs($admin)->post(route('admin.products.variants.store', $product), [
            'sku' => 'TST-VAR-2',
            'price' => 2700,
            'stock' => 10,
            'is_active' => 1,
            'attribute_value_ids' => [$attrValue->id],
        ])->assertSessionHasErrors('attribute_value_ids');
    }
}
