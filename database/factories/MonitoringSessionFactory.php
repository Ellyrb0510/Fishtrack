<?php

namespace Database\Factories;

use App\Models\MonitoringSession;
use App\Models\User;
use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MonitoringSession>
 */
class MonitoringSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'video_id' => Video::factory(),
            'title' => fake()->sentence(4),
            'study_site' => 'Pujada Bay',
            'survey_date' => fake()->date(),
            'notes' => fake()->optional()->sentence(),
            'status' => 'draft',
        ];
    }
}
