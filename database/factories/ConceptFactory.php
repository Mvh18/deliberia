<?php

namespace Database\Factories;

use App\Enums\ConceptKind;
use App\Enums\ConceptLevel;
use App\Models\Concept;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Concept>
 */
class ConceptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'kind' => ConceptKind::Concept,
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
            'level' => null,
            'target_level' => ConceptLevel::Apply,
        ];
    }

    public function level(?ConceptLevel $level, ConceptLevel $target = ConceptLevel::Apply): static
    {
        return $this->state(fn (): array => ['level' => $level, 'target_level' => $target]);
    }

    public function pattern(): static
    {
        return $this->state(fn (): array => ['kind' => ConceptKind::Pattern]);
    }
}
