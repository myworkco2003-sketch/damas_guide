<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name_ar' => 'تصنيف '.fake()->unique()->numerify('####'),
            'name_en' => fake()->unique()->words(2, true),
            'slug' => fake()->unique()->slug(2),
            'icon' => 'map-pin',
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
