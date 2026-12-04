<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function __construct(
        private readonly WholesaleQtyValidator $qtyValidator,
        private readonly CouponService $couponService,
    ) {}

    public function current(Request $request, bool $createIfMissing = false): ?Cart
    {
        $user = $request->user();

        if ($user) {
            $cart = Cart::query()->where('user_id', $user->id)->first();
            if (! $cart && $createIfMissing) {
                $cart = Cart::create([
                    'user_id' => $user->id,
                    'session_id' => $request->session()->getId(),
                ]);
            }

            return $cart;
        }

        $cartKey = $this->guestCartKey($request, $createIfMissing);
        if (! $cartKey) {
            return null;
        }

        $cart = Cart::query()->whereNull('user_id')->where('session_id', $cartKey)->first();
        if (! $cart && $createIfMissing) {
            $cart = Cart::create(['session_id' => $cartKey]);
        }

        return $cart;
    }

    private function guestCartKey(Request $request, bool $create = false): ?string
    {
        $token = $request->session()->get('cart_token');
        if ((! is_string($token) || $token === '') && $create) {
            $token = (string) Str::uuid();
            $request->session()->put('cart_token', $token);
        }

        return is_string($token) && $token !== '' ? $token : null;
    }

    public function itemCount(Request $request): int
    {
        $cart = $this->current($request);
        if (! $cart) {
            return 0;
        }

        return (int) $cart->items()->count();
    }

    public function addItem(Request $request, int $productId, ?int $variantId, int $qty): CartItem
    {
        /** @var Product $product */
        $product = Product::query()->where('is_active', true)->findOrFail($productId);
        $variant = $this->resolveVariant($product, $variantId);

        $cart = $this->current($request, createIfMissing: true);
        $variantKey = $variant?->id ?? 0;

        /** @var CartItem|null $existing */
        $existing = $cart->items()
            ->where('product_id', $product->id)
            ->where('variant_key', $variantKey)
            ->first();

        $targetQty = ($existing?->qty ?? 0) + $qty;
        $this->assertValidItemQtyAndStock($product, $variant, $targetQty);

        if ($existing) {
            $existing->update(['qty' => $targetQty]);

            return $existing->fresh(['product', 'variant']);
        }

        return $cart->items()->create([
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'variant_key' => $variantKey,
            'qty' => $targetQty,
        ]);
    }

    public function updateItemQty(Cart $cart, CartItem $item, int $qty): CartItem
    {
        if ($item->cart_id !== $cart->id) {
            abort(403);
        }

        $item->loadMissing(['product', 'variant']);
        if (! $item->product || ! $item->product->is_active) {
            throw ValidationException::withMessages(['qty' => 'This product is no longer available.']);
        }

        if ($item->product->has_variants && (! $item->variant || ! $item->variant->is_active)) {
            throw ValidationException::withMessages(['qty' => 'This product variant is no longer available.']);
        }

        $this->assertValidItemQtyAndStock($item->product, $item->variant, $qty);
        $item->update(['qty' => $qty]);

        return $item->fresh(['product', 'variant']);
    }

    public function removeItem(Cart $cart, CartItem $item): void
    {
        if ($item->cart_id !== $cart->id) {
            abort(403);
        }

        $item->delete();
    }

    public function applyCoupon(Cart $cart, string $code): void
    {
        $summary = $this->summarize($cart);
        if ($summary['items']->isEmpty()) {
            throw ValidationException::withMessages(['code' => 'Add items to your cart before applying a coupon.']);
        }

        $result = $this->couponService->validateAndCalculate($code, $summary['subtotal']);
        $cart->update(['coupon_id' => $result['coupon']->id]);
    }

    public function removeCoupon(Cart $cart): void
    {
        $cart->update(['coupon_id' => null]);
    }

    /**
     * @return array{
     *     items: Collection<int, CartItem>,
     *     subtotal: float,
     *     discount: float,
     *     total: float,
     *     coupon: Coupon|null,
     *     coupon_error: string|null
     * }
     */
    public function summarize(?Cart $cart): array
    {
        if (! $cart) {
            return [
                'items' => collect(),
                'subtotal' => 0.0,
                'discount' => 0.0,
                'total' => 0.0,
                'coupon' => null,
                'coupon_error' => null,
            ];
        }

        $cart->load(['coupon', 'items.product.primaryImage', 'items.product.qualityTier', 'items.variant']);

        $subtotal = 0.0;
        foreach ($cart->items as $item) {
            $unitPrice = $item->variant
                ? (float) $item->variant->price
                : (float) ($item->product?->price ?? 0);
            $subtotal += round($unitPrice * $item->qty, 2);
        }
        $subtotal = round($subtotal, 2);

        $discount = 0.0;
        $activeCoupon = null;
        $couponError = null;

        if ($cart->coupon && $subtotal > 0) {
            try {
                $validated = $this->couponService->validateAndCalculate($cart->coupon->code, $subtotal);
                $activeCoupon = $validated['coupon'];
                $discount = $validated['discount'];
            } catch (ValidationException $e) {
                $couponError = collect($e->errors())->flatten()->first();
            }
        }

        return [
            'items' => $cart->items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => max(0.0, round($subtotal - $discount, 2)),
            'coupon' => $activeCoupon,
            'coupon_error' => $couponError,
        ];
    }

    public function mergeGuestCartIntoUser(string $guestSessionId, int $userId): void
    {
        $guestCart = Cart::query()
            ->whereNull('user_id')
            ->where('session_id', $guestSessionId)
            ->with('items.product', 'items.variant')
            ->first();

        if (! $guestCart || $guestCart->items->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($guestCart, $userId): void {
            $userCart = Cart::query()->firstOrCreate(['user_id' => $userId]);

            foreach ($guestCart->items as $guestItem) {
                $product = $guestItem->product;
                $variant = $guestItem->variant;
                if (! $product || ! $product->is_active) {
                    continue;
                }
                if ($product->has_variants && (! $variant || ! $variant->is_active)) {
                    continue;
                }

                $available = $variant ? (int) $variant->stock : (int) $product->stock;
                $existing = $userCart->items()
                    ->where('product_id', $product->id)
                    ->where('variant_key', $guestItem->variant_key)
                    ->first();

                $combined = ($existing?->qty ?? 0) + $guestItem->qty;
                if ($product->max_order_qty !== null) {
                    $combined = min($combined, (int) $product->max_order_qty);
                }
                $combined = min($combined, $available);

                $min = max(1, (int) $product->min_order_qty);
                $step = $product->effectiveQtyStep();
                if ($combined < $min) {
                    continue;
                }
                $rem = ($combined - $min) % $step;
                $combined -= $rem;

                if ($existing) {
                    $existing->update(['qty' => $combined]);
                } else {
                    $userCart->items()->create([
                        'product_id' => $product->id,
                        'product_variant_id' => $guestItem->product_variant_id,
                        'variant_key' => $guestItem->variant_key,
                        'qty' => $combined,
                    ]);
                }
            }

            if (! $userCart->coupon_id && $guestCart->coupon_id) {
                $userCart->update(['coupon_id' => $guestCart->coupon_id]);
            }

            $guestCart->delete();
        });
    }

    private function resolveVariant(Product $product, ?int $variantId): ?ProductVariant
    {
        if ($product->has_variants) {
            if (! $variantId) {
                throw ValidationException::withMessages(['product_variant_id' => 'Please select a variant option.']);
            }

            $variant = $product->variants()->where('is_active', true)->find($variantId);
            if (! $variant) {
                throw ValidationException::withMessages(['product_variant_id' => 'Selected variant is invalid or unavailable.']);
            }

            return $variant;
        }

        if ($variantId) {
            throw ValidationException::withMessages(['product_variant_id' => 'This product does not support variants.']);
        }

        return null;
    }

    private function assertValidItemQtyAndStock(Product $product, ?ProductVariant $variant, int $qty): void
    {
        if ($error = $this->qtyValidator->validate($product, $qty)) {
            throw ValidationException::withMessages(['qty' => $error]);
        }

        $stock = $variant ? (int) $variant->stock : (int) $product->stock;
        if ($qty > $stock) {
            throw ValidationException::withMessages([
                'qty' => "Only {$stock} pcs currently in stock for {$product->name}".($variant ? " ({$variant->label})" : '').'.',
            ]);
        }
    }
}
