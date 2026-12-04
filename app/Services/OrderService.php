<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly WholesaleQtyValidator $qtyValidator,
        private readonly CouponService $couponService,
    ) {}

    /**
     * @param  array<string, mixed>  $customerData
     */
    public function placeOrder(Cart $cart, array $customerData, ?int $userId = null): Order
    {
        $idempotencyKey = isset($customerData['idempotency_key']) && $customerData['idempotency_key'] !== ''
            ? (string) $customerData['idempotency_key']
            : null;

        return DB::transaction(function () use ($cart, $customerData, $userId, $idempotencyKey): Order {
            if ($idempotencyKey !== null) {
                $existing = Order::query()->where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return $existing;
                }
            }

            /** @var Cart $lockedCart */
            $lockedCart = Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $cartItems = $lockedCart->items()
                ->orderBy('product_id')
                ->orderBy('product_variant_id')
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your wholesale cart is empty.']);
            }

            $subtotal = 0.0;
            $preparedLines = [];

            foreach ($cartItems as $cartItem) {
                /** @var Product|null $product */
                $product = Product::query()
                    ->with('qualityTier')
                    ->whereKey($cartItem->product_id)
                    ->lockForUpdate()
                    ->first();

                if (! $product || ! $product->is_active) {
                    throw ValidationException::withMessages(['cart' => 'One of the parts in your cart is no longer available.']);
                }

                $variant = null;
                if ($product->has_variants) {
                    if (! $cartItem->product_variant_id) {
                        throw ValidationException::withMessages(['cart' => "Please choose a variant for {$product->name}."]);
                    }
                    /** @var ProductVariant|null $variant */
                    $variant = ProductVariant::query()
                        ->where('product_id', $product->id)
                        ->whereKey($cartItem->product_variant_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $variant || ! $variant->is_active) {
                        throw ValidationException::withMessages(['cart' => "Selected variant for {$product->name} is unavailable."]);
                    }
                }

                $qty = (int) $cartItem->qty;
                if ($qtyError = $this->qtyValidator->validate($product, $qty)) {
                    throw ValidationException::withMessages(['cart' => $qtyError]);
                }

                $availableStock = $variant ? (int) $variant->stock : (int) $product->stock;
                if ($availableStock < $qty) {
                    $label = $variant ? " ({$variant->label})" : '';
                    throw ValidationException::withMessages([
                        'cart' => "Insufficient stock for {$product->name}{$label}. Available: {$availableStock} pcs.",
                    ]);
                }

                $unitPrice = $variant ? (float) $variant->price : (float) $product->price;
                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal = round($subtotal + $lineTotal, 2);

                if ($variant) {
                    $variant->decrement('stock', $qty);
                } else {
                    $product->decrement('stock', $qty);
                }

                $preparedLines[] = [
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'variant_label' => $variant?->label,
                    'sku' => $variant ? $variant->sku : ($product->sku ?? $product->part_code),
                    'part_code' => $product->part_code,
                    'quality_tier_name' => $product->qualityTier?->name ?? 'Standard',
                    'unit_price' => $unitPrice,
                    'qty' => $qty,
                    'line_total' => $lineTotal,
                ];
            }

            $couponId = null;
            $couponCode = null;
            $discountAmount = 0.0;

            if ($lockedCart->coupon_id) {
                $lockedCoupon = \App\Models\Coupon::query()->whereKey($lockedCart->coupon_id)->first();
                if ($lockedCoupon) {
                    $couponResult = $this->couponService->validateAndCalculate($lockedCoupon->code, $subtotal, lockForUpdate: true);
                    $coupon = $couponResult['coupon'];
                    $couponId = $coupon->id;
                    $couponCode = $coupon->code;
                    $discountAmount = $couponResult['discount'];
                    $coupon->increment('used_count');
                }
            }

            $totalAmount = max(0.0, round($subtotal - $discountAmount, 2));

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $userId,
                'coupon_id' => $couponId,
                'coupon_code' => $couponCode,
                'customer_name' => $customerData['customer_name'],
                'customer_phone' => $customerData['customer_phone'],
                'shop_name' => $customerData['shop_name'],
                'shipping_address' => $customerData['shipping_address'],
                'gst_number' => ! empty($customerData['gst_number']) ? strtoupper($customerData['gst_number']) : null,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'status' => Order::STATUS_PENDING,
                'payment_status' => Order::PAYMENT_UNPAID,
                'customer_note' => $customerData['customer_note'] ?? null,
                'idempotency_key' => $idempotencyKey,
                'access_token' => bin2hex(random_bytes(32)),
            ]);

            foreach ($preparedLines as $line) {
                $order->items()->create($line);
            }

            OrderStatusLog::create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => Order::STATUS_PENDING,
                'changed_by' => $userId,
                'note' => 'Order placed via storefront checkout',
                'created_at' => now(),
            ]);

            $lockedCart->items()->delete();
            $lockedCart->update(['coupon_id' => null]);

            return $order->load('items');
        });
    }

    public function transitionStatus(Order $order, string $newStatus, ?int $changedBy = null, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $newStatus, $changedBy, $note): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $lockedOrder->canTransitionTo($newStatus)) {
                throw ValidationException::withMessages([
                    'status' => "Transition from '{$lockedOrder->status}' to '{$newStatus}' is not allowed.",
                ]);
            }

            $fromStatus = $lockedOrder->status;

            if ($newStatus === Order::STATUS_CANCELLED) {
                $this->restoreInventoryAndCoupon($lockedOrder);
            }

            $lockedOrder->update(['status' => $newStatus]);

            OrderStatusLog::create([
                'order_id' => $lockedOrder->id,
                'from_status' => $fromStatus,
                'to_status' => $newStatus,
                'changed_by' => $changedBy,
                'note' => $note,
                'created_at' => now(),
            ]);

            return $lockedOrder->fresh(['items', 'statusLogs.changedByUser', 'coupon']);
        });
    }

    private function restoreInventoryAndCoupon(Order $order): void
    {
        $items = $order->items()->orderBy('product_id')->orderBy('product_variant_id')->get();

        foreach ($items as $item) {
            if ($item->product_variant_id) {
                $variant = ProductVariant::query()->whereKey($item->product_variant_id)->lockForUpdate()->first();
                if ($variant) {
                    $variant->increment('stock', $item->qty);
                }
            } elseif ($item->product_id) {
                $product = Product::query()->whereKey($item->product_id)->lockForUpdate()->first();
                if ($product) {
                    $product->increment('stock', $item->qty);
                }
            }
        }

        if ($order->coupon_id) {
            $coupon = \App\Models\Coupon::query()->whereKey($order->coupon_id)->lockForUpdate()->first();
            if ($coupon && $coupon->used_count > 0) {
                $coupon->decrement('used_count');
            }
        }
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'ORD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
