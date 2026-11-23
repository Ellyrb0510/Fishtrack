<?php

namespace Database\Factories;

use App\Models\AbundanceResult;
use App\Models\FishSpecies;
use App\Models\ProcessingJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AbundanceResult>
 */
class AbundanceResultFactory extends Factory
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
            'class_label' => 'Spiny Chromis',
            'detection_count' => 24,
            'estimated_unique_fish' => 4,
            'is_unclassified' => false,
        ];
    }
}
