<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\QualityTier;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = ucwords(fake()->words(3, true)).' Part';
        $unique = fake()->unique()->numberBetween(1000, 99999);

        return [
            'category_id' => Category::factory(),
            'quality_tier_id' => QualityTier::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.$unique,
            'part_code' => strtoupper(fake()->bothify('PRT-###-??')),
            'sku' => 'SKU-'.$unique,
            'description' => fake()->paragraph(),
            'price' => fake()->randomFloat(2, 150, 12000),
            'stock' => fake()->numberBetween(10, 250),
            'min_order_qty' => 1,
            'max_order_qty' => null,
            'qty_step' => null,
            'has_variants' => false,
            'is_active' => true,
        ];
    }
}
