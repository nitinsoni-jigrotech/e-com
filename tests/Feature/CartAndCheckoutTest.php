<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CartAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_enforces_wholesale_min_max_step_and_stock_server_side(): void
    {
        // iPhone 13 Soft OLED Display has min_order_qty=2, max_order_qty=100, qty_step=2
        $product = Product::where('part_code', 'APL-13-DSP-CO')->firstOrFail();

        // Below min_order_qty
        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'qty' => 1,
        ])->assertSessionHasErrors('qty');

        // Invalid step (3 is not valid for min=2, step=2)
        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'qty' => 3,
        ])->assertSessionHasErrors('qty');

        // Valid add
        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'qty' => 4,
        ])->assertRedirect(route('cart.index'));

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('12,600.00'); // 4 * 3150.00 from DB

        $cartItemId = CartItem::latest('id')->value('id');

        // Exceeding stock fails
        $this->patch(route('cart.items.update', $cartItemId), [
            'qty' => 99999,
        ])->assertSessionHasErrors('qty');

        // Valid update to 6 pcs
        $this->patch(route('cart.items.update', $cartItemId), [
            'qty' => 6,
        ])->assertRedirect(route('cart.index'));

        $this->get(route('cart.index'))->assertSee('18,900.00');

        // Remove item
        $this->delete(route('cart.items.destroy', $cartItemId))->assertRedirect(route('cart.index'));
    }

    public function test_coupon_validation_and_discount_calculation(): void
    {
        // Seeded coupon B2B500 requires min_order_amount 5000
        $cheapPart = Product::where('part_code', 'XIA-CHG-CP')->firstOrFail(); // price 210, min 10 -> 2100

        $this->post(route('cart.items.store'), [
            'product_id' => $cheapPart->id,
            'qty' => 10,
        ])->assertRedirect(route('cart.index'));

        $this->post(route('cart.coupon.apply'), ['code' => 'B2B500'])
            ->assertSessionHasErrors('code');

        // Add high-value variant item so subtotal >= 5000
        $variantProduct = Product::where('has_variants', true)->firstOrFail();
        $variant = $variantProduct->variants()->firstOrFail();

        $this->post(route('cart.items.store'), [
            'product_id' => $variantProduct->id,
            'product_variant_id' => $variant->id,
            'qty' => $variantProduct->min_order_qty,
        ])->assertRedirect(route('cart.index'));

        $this->post(route('cart.coupon.apply'), ['code' => 'b2b500'])
            ->assertRedirect(route('cart.index'));

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('B2B500')
            ->assertSee('-&#8377;500.00', false);

        $this->delete(route('cart.coupon.remove'))
            ->assertRedirect(route('cart.index'));
    }

    public function test_guest_checkout_creates_order_deducts_stock_renders_whatsapp_and_cancels_cleanly(): void
    {
        $variantProduct = Product::where('part_code', 'APL-13-DSP-OG')->firstOrFail();
        $variant = $variantProduct->variants()->firstOrFail();
        $initialStock = $variant->stock;

        $coupon = Coupon::where('code', 'B2B500')->firstOrFail();
        $initialUsed = $coupon->used_count;

        $this->post(route('cart.items.store'), [
            'product_id' => $variantProduct->id,
            'product_variant_id' => $variant->id,
            'qty' => 2,
        ])->assertRedirect(route('cart.index'));

        $this->post(route('cart.coupon.apply'), ['code' => 'B2B500'])->assertRedirect(route('cart.index'));

        $idempotencyKey = Str::uuid()->toString();

        $response = $this->post(route('checkout.store'), [
            'customer_name' => 'Amit Sharma',
            'customer_phone' => '9876501234',
            'shop_name' => 'Sharma Mobile Zone',
            'shipping_address' => '18 Nehru Place, New Delhi',
            'gst_number' => '07AABCS1429B1ZB',
            'customer_note' => 'Pack safely',
            'idempotency_key' => $idempotencyKey,
        ]);

        $order = Order::where('idempotency_key', $idempotencyKey)->firstOrFail();
        $response->assertRedirect(route('checkout.success', ['order' => $order->order_number, 'token' => $order->access_token]));

        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame(Order::PAYMENT_UNPAID, $order->payment_status);
        $this->assertSame($initialStock - 2, $variant->fresh()->stock);
        $this->assertSame($initialUsed + 1, $coupon->fresh()->used_count);
        $this->assertDatabaseHas('order_status_logs', ['order_id' => $order->id, 'to_status' => 'pending']);

        // Unauthorized access without token must be forbidden
        $this->get(route('checkout.success', ['order' => $order->order_number]))->assertForbidden();

        // Success page with valid token shows order summary + WhatsApp button
        $this->get(route('checkout.success', ['order' => $order->order_number, 'token' => $order->access_token]))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Send order on WhatsApp')
            ->assertSee('https://wa.me/919876543210?text=', false);

        // Guest tracking works with matching phone and fails with wrong phone
        $this->post(route('orders.track.lookup'), [
            'order_number' => $order->order_number,
            'phone' => '9999999999',
        ])->assertSessionHasErrors('order_number');

        $this->post(route('orders.track.lookup'), [
            'order_number' => $order->order_number,
            'phone' => '+91 9876501234',
        ])->assertOk()->assertSee($order->order_number)->assertSee('pending');

        // Admin cancel restores stock & coupon usage
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), [
            'status' => Order::STATUS_CANCELLED,
            'note' => 'Test cancel',
        ])->assertRedirect();

        $this->assertSame($initialStock, $variant->fresh()->stock);
        $this->assertSame($initialUsed, $coupon->fresh()->used_count);
    }

    public function test_guest_cart_merges_on_login_and_customer_order_history_is_isolated(): void
    {
        $simple = Product::where('part_code', 'APL-14P-DSP-OG')->firstOrFail();

        $this->post(route('cart.items.store'), [
            'product_id' => $simple->id,
            'qty' => 2,
        ])->assertRedirect(route('cart.index'));

        $this->post('/login', [
            'email' => 'customer@example.com',
            'password' => 'password',
        ])->assertRedirect(route('account.index', absolute: false));

        $this->get(route('cart.index'))->assertOk()->assertSee($simple->name);

        $customer = User::where('email', 'customer@example.com')->firstOrFail();
        $otherOrder = Order::factory()->create(['user_id' => null]);

        $this->actingAs($customer)->get(route('account.orders.index'))->assertOk();
        $this->actingAs($customer)->get(route('account.orders.show', $otherOrder))->assertForbidden();
    }
}
