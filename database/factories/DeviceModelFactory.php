<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\DeviceModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DeviceModel>
 */
class DeviceModelFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Model '.fake()->unique()->bothify('??-###');

        return [
            'brand_id' => Brand::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'image_path' => null,
            'is_popular' => fake()->boolean(40),
            'sort_order' => fake()->numberBetween(0, 50),
            'is_active' => true,
        ];
    }
}
