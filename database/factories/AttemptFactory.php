<?php

namespace Database\Factories;

use App\Enums\AttemptResult;
use App\Models\Attempt;
use App\Models\Problem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attempt>
 */
class AttemptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'problem_id' => Problem::factory(),
            'result' => AttemptResult::Solved,
            'duration_minutes' => fake()->numberBetween(5, 60),
            'self_rating' => fake()->numberBetween(1, 4),
            'used_hint' => false,
            'language' => 'Python',
            'attempted_at' => now(),
        ];
    }
}
