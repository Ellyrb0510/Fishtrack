<?php

namespace Database\Factories;

use App\Models\BiodiversityResult;
use App\Models\ProcessingJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BiodiversityResult>
 */
class BiodiversityResultFactory extends Factory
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
            'observed_species_richness' => 3,
            'classified_fish_count' => 12,
            'shannon_index' => 1.045639,
            'species_evenness' => 0.951426,
            'excludes_unclassified' => true,
            'calculated_at' => now(),
        ];
    }
}
