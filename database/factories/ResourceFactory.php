<?php

namespace Database\Factories;

use App\Enums\MetadataStatus;
use App\Enums\ResourceStatus;
use App\Enums\ResourceType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<\App\Models\Resource>
 */
class ResourceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => ResourceType::Article,
            'url' => 'https://'.fake()->domainName().'/'.fake()->slug(3),
            'youtube_video_id' => null,
            'title' => fake()->sentence(4),
            'author' => fake()->name(),
            'duration_seconds' => null,
            'thumbnail_url' => null,
            'status' => ResourceStatus::Pending,
            'metadata_status' => MetadataStatus::NotApplicable,
        ];
    }

    public function video(?string $videoId = null): static
    {
        $videoId ??= Str::random(11);

        return $this->state(fn (): array => [
            'type' => ResourceType::Video,
            'url' => "https://www.youtube.com/watch?v={$videoId}",
            'youtube_video_id' => $videoId,
            'duration_seconds' => 600,
            'thumbnail_url' => "https://i.ytimg.com/vi/{$videoId}/hqdefault.jpg",
            'metadata_status' => MetadataStatus::Fetched,
        ]);
    }

    public function course(): static
    {
        return $this->state(fn (): array => ['type' => ResourceType::Course]);
    }

    public function completed(): static
    {
        return $this->state(fn (): array => ['status' => ResourceStatus::Completed]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (): array => ['status' => ResourceStatus::InProgress]);
    }
}
