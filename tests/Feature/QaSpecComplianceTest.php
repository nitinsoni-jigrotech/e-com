<?php

use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\DeviceModel;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\QualityTier;
use App\Models\User;
use App\Services\HtmlSanitizer;
use App\Services\OrderService;
use App\Services\SettingsService;
use App\Services\WhatsAppMessageBuilder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

test('category nesting supports multi-level tree, prevents cycles, and restricts orphan deletes', function () {
    $root = Category::create(['name' => 'Root Tech', 'slug' => 'root-tech', 'sort_order' => 1, 'is_active' => true]);
    $child = Category::create(['parent_id' => $root->id, 'name' => 'Mid Tech', 'slug' => 'mid-tech', 'sort_order' => 1, 'is_active' => true]);
    $grand = Category::create(['parent_id' => $child->id, 'name' => 'Leaf Tech', 'slug' => 'leaf-tech', 'sort_order' => 1, 'is_active' => true]);

    expect($grand->parent->id)->toBe($child->id)
        ->and($child->parent->id)->toBe($root->id)
        ->and($root->children->pluck('id')->all())->toContain($child->id);

    $admin = User::where('email', 'admin@example.com')->firstOrFail();

    $this->actingAs($admin)
        ->put(route('admin.categories.update', $root), [
            'parent_id' => $grand->id,
            'name' => $root->name,
            'slug' => $root->slug,
            'is_active' => 1,
        ])
        ->assertSessionHasErrors('parent_id');

    $this->actingAs($admin)
        ->delete(route('admin.categories.destroy', $root))
        ->assertSessionHas('error');

    expect(Category::find($root->id))->not->toBeNull();
});

test('device-part compatibility uses strict pivot with part code and rejects mismatched brand/model', function () {
    $apple = Brand::where('slug', 'apple')->firstOrFail();
    $samsung = Brand::where('slug', 'samsung')->firstOrFail();
    $iphone13 = DeviceModel::where('brand_id', $apple->id)->where('slug', 'iphone-13')->firstOrFail();
    $samsungPart = Product::where('part_code', 'SAM-S23-DSP-OG')->firstOrFail();

    $this->get(route('models.show', [$apple, $iphone13]))
        ->assertOk()
        ->assertSee('iPhone 13 OLED Display Assembly')
        ->assertDontSee($samsungPart->name);

    $this->get(route('models.show', [$samsung, $iphone13]))->assertNotFound();

    $applePart = $iphone13->products()->where('products.part_code', 'APL-13-DSP-OG')->firstOrFail();
    expect($applePart->pivot->part_code)->not->toBeEmpty();
});

test('quality tier displays badge and warranty and blocks delete when assigned to products', function () {
    $tier = QualityTier::where('slug', 'og-grade')->firstOrFail();
    $product = Product::where('quality_tier_id', $tier->id)->firstOrFail();

    $this->get(route('products.show', $product))
        ->assertOk()
        ->assertSee($tier->badge_label)
        ->assertSee($tier->warranty_text);

    $admin = User::where('email', 'admin@example.com')->firstOrFail();
    $this->actingAs($admin)
        ->delete(route('admin.quality-tiers.destroy', $tier))
        ->assertSessionHas('error');
});

test('variants maintain independent sku price stock while variant-less products remain supported', function () {
    $variantProduct = Product::where('has_variants', true)->with('variants')->firstOrFail();
    expect($variantProduct->variants->count())->toBeGreaterThan(1);

    $v1 = $variantProduct->variants[0];
    $v2 = $variantProduct->variants[1];
    expect($v1->sku)->not->toBe($v2->sku)
        ->and((float) $v1->price)->not->toBe((float) $v2->price);

    $simpleProduct = Product::where('has_variants', false)->firstOrFail();
    expect($simpleProduct->sku)->not->toBeEmpty()
        ->and($simpleProduct->stock)->toBeGreaterThan(0);

    // Passing variant id to variant-less product must fail validation
    $this->post(route('cart.items.store'), [
        'product_id' => $simpleProduct->id,
        'product_variant_id' => $v1->id,
        'qty' => $simpleProduct->min_order_qty,
    ])->assertSessionHasErrors('product_variant_id');
});

test('min, max, and step qty rules are enforced server-side on cart add and update', function () {
    $product = Product::factory()->create([
        'category_id' => Category::firstOrFail()->id,
        'quality_tier_id' => QualityTier::firstOrFail()->id,
        'min_order_qty' => 5,
        'max_order_qty' => 15,
        'qty_step' => 5,
        'stock' => 100,
        'price' => 400,
        'has_variants' => false,
    ]);

    $this->post(route('cart.items.store'), ['product_id' => $product->id, 'qty' => 4])
        ->assertSessionHasErrors('qty');

    $this->post(route('cart.items.store'), ['product_id' => $product->id, 'qty' => 7])
        ->assertSessionHasErrors('qty');

    $this->post(route('cart.items.store'), ['product_id' => $product->id, 'qty' => 20])
        ->assertSessionHasErrors('qty');

    $this->post(route('cart.items.store'), ['product_id' => $product->id, 'qty' => 10])
        ->assertRedirect(route('cart.index'));

    $item = CartItem::latest('id')->firstOrFail();
    $this->patch(route('cart.items.update', $item), ['qty' => 12])
        ->assertSessionHasErrors('qty');
});

test('cart ignores spoofed client price and always computes price from database', function () {
    $product = Product::where('has_variants', false)->firstOrFail();
    $expectedPrice = number_format((float) $product->price * $product->min_order_qty, 2);

    $this->post(route('cart.items.store'), [
        'product_id' => $product->id,
        'qty' => $product->min_order_qty,
        'price' => 1.00,
        'unit_price' => 0.01,
    ])->assertRedirect(route('cart.index'));

    $this->get(route('cart.index'))
        ->assertOk()
        ->assertSee($expectedPrice)
        ->assertDontSee('&#8377;0.01', false);
});

test('coupon rules enforce date window, min order amount, usage limit, and max discount cap', function () {
    $product = Product::where('part_code', 'APL-14P-DSP-OG')->firstOrFail(); // 8900, min 1
    $this->post(route('cart.items.store'), ['product_id' => $product->id, 'qty' => 1])
        ->assertRedirect(route('cart.index'));

    Coupon::create([
        'code' => 'EXPIRED10',
        'type' => Coupon::TYPE_PERCENT,
        'value' => 10,
        'min_order_amount' => 100,
        'starts_at' => now()->subDays(10),
        'ends_at' => now()->subDay(),
        'is_active' => true,
    ]);
    $this->post(route('cart.coupon.apply'), ['code' => 'EXPIRED10'])->assertSessionHasErrors('code');

    Coupon::create([
        'code' => 'MAXED10',
        'type' => Coupon::TYPE_FIXED,
        'value' => 200,
        'min_order_amount' => 100,
        'usage_limit' => 5,
        'used_count' => 5,
        'is_active' => true,
    ]);
    $this->post(route('cart.coupon.apply'), ['code' => 'MAXED10'])->assertSessionHasErrors('code');

    Coupon::create([
        'code' => 'CAP20',
        'type' => Coupon::TYPE_PERCENT,
        'value' => 20,
        'min_order_amount' => 1000,
        'max_discount' => 750,
        'is_active' => true,
    ]);
    $this->post(route('cart.coupon.apply'), ['code' => 'CAP20'])->assertRedirect(route('cart.index'));

    // 20% of 8900 = 1780, capped at 750 -> total 8150.00
    $this->get(route('cart.index'))
        ->assertOk()
        ->assertSee('-&#8377;750.00', false)
        ->assertSee('8,150.00');
});

test('checkout creates order transactionally, enforces idempotency, and protects against stock oversell', function () {
    $product = Product::factory()->create([
        'category_id' => Category::firstOrFail()->id,
        'quality_tier_id' => QualityTier::firstOrFail()->id,
        'min_order_qty' => 1,
        'stock' => 5,
        'price' => 1000,
        'has_variants' => false,
    ]);

    $this->post(route('cart.items.store'), ['product_id' => $product->id, 'qty' => 4])
        ->assertRedirect(route('cart.index'));

    // Simulate concurrent stock depletion before checkout executes
    $product->update(['stock' => 2]);

    $this->post(route('checkout.store'), [
        'customer_name' => 'Ravi Kumar',
        'customer_phone' => '9876543211',
        'shop_name' => 'Ravi Spares',
        'shipping_address' => 'Main Market, Delhi',
        'idempotency_key' => Str::uuid()->toString(),
    ])->assertSessionHasErrors('cart');

    expect(Order::where('customer_phone', '9876543211')->exists())->toBeFalse()
        ->and($product->fresh()->stock)->toBe(2);

    // Now replenish stock and complete idempotent checkout
    $product->update(['stock' => 10]);
    $key = Str::uuid()->toString();

    $this->post(route('checkout.store'), [
        'customer_name' => 'Ravi Kumar',
        'customer_phone' => '9876543211',
        'shop_name' => 'Ravi Spares',
        'shipping_address' => 'Main Market, Delhi',
        'gst_number' => '07AABCR1234A1Z5',
        'idempotency_key' => $key,
    ])->assertRedirect();

    // Replaying same idempotency_key must not create a second order or deduct stock again
    $this->post(route('checkout.store'), [
        'customer_name' => 'Ravi Kumar',
        'customer_phone' => '9876543211',
        'shop_name' => 'Ravi Spares',
        'shipping_address' => 'Main Market, Delhi',
        'idempotency_key' => $key,
    ]);

    expect(Order::where('idempotency_key', $key)->count())->toBe(1)
        ->and($product->fresh()->stock)->toBe(6);
});

test('order status transitions are strictly forward-only and cancel restores stock', function () {
    $service = app(OrderService::class);
    $variant = ProductVariant::firstOrFail();
    $startStock = $variant->stock;

    $order = Order::factory()->create(['status' => Order::STATUS_PENDING]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_id' => $variant->product_id,
        'product_variant_id' => $variant->id,
        'qty' => 4,
    ]);

    expect(fn () => $service->transitionStatus($order, Order::STATUS_DISPATCHED))
        ->toThrow(ValidationException::class);

    $service->transitionStatus($order, Order::STATUS_CONFIRMED, note: 'Confirmed');
    $service->transitionStatus($order, Order::STATUS_DISPATCHED, note: 'Shipped');

    // Backward or cancel from dispatched must fail
    expect(fn () => $service->transitionStatus($order->fresh(), Order::STATUS_CONFIRMED))
        ->toThrow(ValidationException::class);
    expect(fn () => $service->transitionStatus($order->fresh(), Order::STATUS_CANCELLED))
        ->toThrow(ValidationException::class);

    $service->transitionStatus($order->fresh(), Order::STATUS_DELIVERED, note: 'Delivered');
    expect($order->fresh()->status)->toBe(Order::STATUS_DELIVERED);

    // Separate pending order cancelled -> stock must restore
    $cancelOrder = Order::factory()->create(['status' => Order::STATUS_PENDING]);
    OrderItem::factory()->create([
        'order_id' => $cancelOrder->id,
        'product_id' => $variant->product_id,
        'product_variant_id' => $variant->id,
        'qty' => 3,
    ]);

    $service->transitionStatus($cancelOrder, Order::STATUS_CANCELLED, note: 'Cancelled');
    expect($variant->fresh()->stock)->toBe($startStock + 3);
});

test('whatsapp message builder produces valid properly urlencoded wa.me links', function () {
    $builder = app(WhatsAppMessageBuilder::class);
    $order = Order::factory()->create([
        'order_number' => 'ORD-20261204-WA1234',
        'customer_name' => 'Suresh & Co',
        'customer_phone' => '+91 98111-22233',
        'shop_name' => 'Suresh Repairs #1',
        'total_amount' => 4500.00,
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_name' => 'OLED Display & Frame',
        'qty' => 2,
        'unit_price' => 2250,
        'line_total' => 4500,
    ]);

    $message = $builder->buildCustomerOrderMessage($order);
    $url = $builder->buildWaMeUrl('9876543210', $message);

    expect($url)->toStartWith('https://wa.me/919876543210?text=')
        ->and($url)->not->toContain(' ')
        ->and($url)->toContain(rawurlencode('ORD-20261204-WA1234'))
        ->and($url)->toContain(rawurlencode('Suresh & Co'));

    $statusUrl = $builder->buildWaMeUrl($order->customer_phone, $builder->buildAdminStatusUpdateMessage($order));
    expect($statusUrl)->toStartWith('https://wa.me/919811122233?text=');
});

test('settings cache invalidates on admin update and reflects immediately', function () {
    $settings = app(SettingsService::class);
    $settings->all();
    expect(Cache::has(SettingsService::CACHE_KEY))->toBeTrue();

    $admin = User::where('email', 'admin@example.com')->firstOrFail();
    $this->actingAs($admin)->put(route('admin.settings.update'), [
        'site_name' => 'Updated Spares Hub',
        'primary_color' => '#123456',
        'secondary_color' => '#654321',
        'accent_color' => '#ABCDEF',
        'whatsapp_order_number' => '919988776655',
    ])->assertRedirect();

    expect(Cache::has(SettingsService::CACHE_KEY))->toBeFalse()
        ->and($settings->get('site_name'))->toBe('Updated Spares Hub');
});

test('cms html sanitizer removes dangerous tags, event attributes, and javascript links', function () {
    $sanitizer = app(HtmlSanitizer::class);
    $dirty = '<h2 onclick="alert(1)">Policy</h2><p>Hello</p><script>steal()</script><iframe src="https://evil.test"></iframe><a href="javascript:alert(1)">Bad</a><a href="https://example.com">Good</a>';

    $clean = $sanitizer->sanitize($dirty);

    expect($clean)->toContain('<h2>Policy</h2>')
        ->and($clean)->toContain('<p>Hello</p>')
        ->and($clean)->toContain('https://example.com')
        ->and($clean)->not->toContain('<script')
        ->and($clean)->not->toContain('<iframe')
        ->and($clean)->not->toContain('onclick')
        ->and($clean)->not->toContain('javascript:');

    $page = Page::where('slug', 'terms')->firstOrFail();
    $admin = User::where('email', 'admin@example.com')->firstOrFail();
    $this->actingAs($admin)->put(route('admin.pages.update', $page), [
        'title' => $page->title,
        'slug' => $page->slug,
        'content' => $dirty,
        'is_published' => 1,
    ])->assertRedirect(route('admin.pages.index'));

    $this->get(route('pages.show', $page))
        ->assertOk()
        ->assertDontSee('steal()', false)
        ->assertDontSee('<iframe', false)
        ->assertDontSee('onclick', false)
        ->assertDontSee('javascript:', false)
        ->assertDontSee('&amp;amp;', false);
});

test('admin middleware blocks guests and returns 403 for non-admin customers across admin endpoints', function () {
    $customer = User::where('email', 'customer@example.com')->firstOrFail();

    $this->get('/admin')->assertRedirect('/login');
    $this->actingAs($customer)->get('/admin')->assertForbidden();
    $this->actingAs($customer)->get('/admin/products')->assertForbidden();
    $this->actingAs($customer)->get('/admin/settings')->assertForbidden();
    $this->actingAs($customer)->post('/admin/brands', ['name' => 'Hack'])->assertForbidden();
    $this->actingAs($customer)->put('/admin/settings', ['site_name' => 'Hack'])->assertForbidden();
});
