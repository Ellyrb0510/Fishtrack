<?php

namespace Database\Factories;

use App\Models\MonitoringSession;
use App\Models\ProcessingJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProcessingJob>
 */
class ProcessingJobFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'monitoring_session_id' => MonitoringSession::factory(),
            'processing_mode' => 'model',
            'status' => 'queued',
            'progress' => 0,
            'confidence_threshold' => null,
            'annotated_video_path' => null,
            'error_message' => null,
            'started_at' => null,
            'completed_at' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => 'completed',
            'progress' => 100,
            'started_at' => now()->subMinute(),
            'completed_at' => now(),
        ]);
    }

    public function modelMode(): static
    {
        return $this->state(fn (): array => [
            'processing_mode' => 'model',
        ]);
    }
}
