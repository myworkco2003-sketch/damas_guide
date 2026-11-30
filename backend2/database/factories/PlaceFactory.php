<?php

namespace Database\Factories;

use App\Models\Place;
use App\Models\SubCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Place>
 */
class PlaceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title_ar' => 'مكان '.fake()->unique()->numerify('####'),
            'title_en' => fake()->unique()->words(2, true),
            'description' => '',
            'sub_category_id' => SubCategory::factory(),
            'admin_area_id' => null,
            'sector' => 'Public',
            'latitude' => fake()->randomFloat(6, 33.45, 33.58),
            'longitude' => fake()->randomFloat(6, 36.20, 36.38),
            'location_text' => '',
            'opening_hours' => [],
            'is_verified' => true,
            'is_visible' => true,
        ];
    }

    public function hidden(): static
    {
        return $this->state(['is_visible' => false]);
    }

    public function sector(string $sector): static
    {
        return $this->state(['sector' => $sector]);
    }

    public function at(float $lon, float $lat): static
    {
        return $this->state(['longitude' => $lon, 'latitude' => $lat]);
    }
}
