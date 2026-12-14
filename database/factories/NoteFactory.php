<?php

namespace Database\Factories;

use App\Models\Note;
use App\Models\Resource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Note>
 */
class NoteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'notable_type' => 'resource',
            'notable_id' => Resource::factory(),
            'body' => fake()->sentence(),
            'timestamp_seconds' => null,
        ];
    }
}
