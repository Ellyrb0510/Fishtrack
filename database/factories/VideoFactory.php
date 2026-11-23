<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Video>
 */
class VideoFactory extends Factory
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
            'original_filename' => fake()->word().'.mp4',
            'storage_path' => 'videos/'.Str::uuid().'.mp4',
            'mime_type' => 'video/mp4',
            'file_size' => fake()->numberBetween(1024, 5 * 1024 * 1024),
            'processing_status' => 'uploaded',
        ];
    }
}
