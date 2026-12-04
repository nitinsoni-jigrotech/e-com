<?php

namespace App\Services;

use App\Models\Coupon;
use Illuminate\Validation\ValidationException;

class CouponService
{
    /**
     * @return array{coupon: Coupon, discount: float}
     */
    public function validateAndCalculate(string $rawCode, float $subtotal, bool $lockForUpdate = false): array
    {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            throw ValidationException::withMessages(['code' => 'Please enter a coupon code.']);
        }

        $query = Coupon::query()->where('code', $code);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        /** @var Coupon|null $coupon */
        $coupon = $query->first();

        if (! $coupon || ! $coupon->is_active) {
            throw ValidationException::withMessages(['code' => 'This coupon code is invalid or inactive.']);
        }

        $now = now();
        if ($coupon->starts_at && $coupon->starts_at->gt($now)) {
            throw ValidationException::withMessages(['code' => 'This coupon is not active yet.']);
        }

        if ($coupon->ends_at && $coupon->ends_at->lt($now)) {
            throw ValidationException::withMessages(['code' => 'This coupon has expired.']);
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw ValidationException::withMessages(['code' => 'This coupon has reached its usage limit.']);
        }

        $minOrder = (float) $coupon->min_order_amount;
        if ($subtotal < $minOrder) {
            throw ValidationException::withMessages([
                'code' => 'Minimum order amount of Rs. ' . number_format($minOrder, 2) . ' is required for this coupon.',
            ]);
        }

        $discount = $this->calculateDiscount($coupon, $subtotal);

        return [
            'coupon' => $coupon,
            'discount' => $discount,
        ];
    }

    public function calculateDiscount(Coupon $coupon, float $subtotal): float
    {
        if ($subtotal <= 0) {
            return 0.0;
        }

        if ($coupon->type === Coupon::TYPE_PERCENT) {
            $discount = round($subtotal * ((float) $coupon->value / 100), 2);
            if ($coupon->max_discount !== null) {
                $discount = min($discount, (float) $coupon->max_discount);
            }
        } else {
            $discount = (float) $coupon->value;
        }

        return round(min($discount, $subtotal), 2);
    }
}
