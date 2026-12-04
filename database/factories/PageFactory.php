<?php

namespace Database\Factories;

use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    public function definition(): array
    {
        $title = ucwords(fake()->words(2, true));

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(10, 999),
            'content' => '<p>'.fake()->paragraph(3).'</p>',
            'meta_title' => $title,
            'meta_description' => fake()->sentence(),
            'is_published' => true,
        ];
    }
}
