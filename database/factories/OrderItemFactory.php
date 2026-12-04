<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        $qty = fake()->numberBetween(1, 5);
        $unitPrice = fake()->randomFloat(2, 200, 5000);

        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'product_variant_id' => null,
            'product_name' => ucwords(fake()->words(3, true)),
            'variant_label' => null,
            'sku' => 'SKU-'.fake()->unique()->numberBetween(1000, 99999),
            'part_code' => strtoupper(fake()->bothify('PRT-###')),
            'quality_tier_name' => 'OG Grade',
            'unit_price' => $unitPrice,
            'qty' => $qty,
            'line_total' => round($unitPrice * $qty, 2),
        ];
    }
}
