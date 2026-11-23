<?php

namespace Database\Factories;

use App\Models\FishSpecies;
use App\Models\FishTrack;
use App\Models\ProcessingJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FishTrack>
 */
class FishTrackFactory extends Factory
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
            'fish_species_id' => FishSpecies::factory(),
            'external_track_id' => fake()->unique()->numerify('track-####'),
            'class_label' => 'Spiny Chromis',
            'first_frame' => 1,
            'last_frame' => 150,
            'detection_count' => 30,
            'is_counted_as_unique' => true,
        ];
    }
}
