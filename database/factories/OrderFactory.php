<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 1000, 25000);

        return [
            'order_number' => 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'user_id' => null,
            'coupon_id' => null,
            'coupon_code' => null,
            'customer_name' => fake()->name(),
            'customer_phone' => '98'.fake()->numerify('########'),
            'shop_name' => fake()->company().' Telecom',
            'shipping_address' => fake()->address(),
            'gst_number' => null,
            'subtotal' => $subtotal,
            'discount_amount' => 0,
            'total_amount' => $subtotal,
            'status' => Order::STATUS_PENDING,
            'payment_status' => Order::PAYMENT_UNPAID,
            'payment_note' => null,
            'customer_note' => null,
            'idempotency_key' => Str::uuid()->toString(),
            'access_token' => bin2hex(random_bytes(32)),
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_status' => Order::PAYMENT_PAID,
        ]);
    }
}
