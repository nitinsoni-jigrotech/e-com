<?php

namespace Database\Factories;

use App\Models\QualityTier;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<QualityTier>
 */
class QualityTierFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => ucwords($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 999),
            'badge_label' => strtoupper(fake()->lexify('TIER-???')),
            'badge_color' => fake()->hexColor(),
            'warranty_text' => '30 Days Replacement Warranty',
            'sort_order' => fake()->numberBetween(0, 10),
            'is_active' => true,
        ];
    }
}
