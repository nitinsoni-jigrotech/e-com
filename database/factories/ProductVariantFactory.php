<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        $unique = fake()->unique()->numberBetween(1000, 99999);

        return [
            'product_id' => Product::factory(),
            'sku' => 'VAR-'.$unique,
            'combination_key' => (string) $unique,
            'label' => fake()->colorName(),
            'price' => fake()->randomFloat(2, 200, 15000),
            'stock' => fake()->numberBetween(5, 100),
            'is_active' => true,
        ];
    }
}
