<?php

namespace Database\Factories;

use App\Enums\Difficulty;
use App\Enums\MetadataStatus;
use App\Enums\Platform;
use App\Models\Problem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Problem>
 */
class ProblemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = Str::slug(fake()->unique()->word().' '.fake()->word().' '.fake()->unique()->numberBetween(1, 99999));

        return [
            'user_id' => User::factory(),
            'platform' => Platform::LeetCode,
            'slug' => $slug,
            'url' => "https://leetcode.com/problems/{$slug}/",
            'title' => Str::headline($slug),
            'difficulty' => Difficulty::Medium,
            'is_paid_only' => false,
            'metadata_status' => MetadataStatus::Fetched,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (): array => ['is_paid_only' => true]);
    }
}
