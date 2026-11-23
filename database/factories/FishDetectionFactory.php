<?php

namespace Database\Factories;

use App\Models\FishDetection;
use App\Models\FishSpecies;
use App\Models\ProcessingJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FishDetection>
 */
class FishDetectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'processing_job_id' => ProcessingJob::factory(),
            'fish_track_id' => null,
            'fish_species_id' => FishSpecies::factory(),
            'class_label' => 'Spiny Chromis',
            'frame_number' => fake()->numberBetween(1, 1000),
            'timestamp_seconds' => fake()->randomFloat(3, 0, 600),
            'confidence' => fake()->randomFloat(5, 0.5, 1),
            'bounding_box' => [
                'x_min' => 120,
                'y_min' => 80,
                'x_max' => 220,
                'y_max' => 180,
            ],
        ];
    }
}
