<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('SAVE##??')),
            'type' => fake()->randomElement([Coupon::TYPE_PERCENT, Coupon::TYPE_FIXED]),
            'value' => fake()->randomFloat(2, 5, 500),
            'min_order_amount' => 1000,
            'max_discount' => null,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'usage_limit' => 100,
            'used_count' => 0,
            'is_active' => true,
        ];
    }
}
