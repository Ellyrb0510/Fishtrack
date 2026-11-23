<?php

namespace Database\Factories;

use App\Models\FishSpecies;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FishSpecies>
 */
class FishSpeciesFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'model_class_name' => null,
            'scientific_name' => null,
            'description' => fake()->optional()->sentence(),
            'is_unclassified' => false,
            'is_active' => true,
        ];
    }
}
