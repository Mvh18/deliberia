<?php

namespace Tests\Feature\Resources;

use App\Enums\MetadataStatus;
use App\Enums\ResourceStatus;
use App\Enums\ResourceType;
use App\Integrations\Metadata\VideoMetadata;
use App\Integrations\Metadata\VideoMetadataProvider;
use App\Jobs\FetchVideoMetadata;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeVideoMetadataProvider;
use Tests\TestCase;

class RegisterVideoTest extends TestCase
{
    use RefreshDatabase;

    private const VIDEO_ID = 'dQw4w9WgXcQ';

    private function store(User $user, string $url)
    {
        return $this->actingAs($user)->post(route('resources.store'), ['type' => 'video', 'url' => $url]);
    }

    public function test_pasting_a_youtube_url_creates_the_resource_with_its_metadata_without_manual_input(): void
    {
        $fake = FakeVideoMetadataProvider::succeeding(new VideoMetadata('Never Gonna Give You Up', 'Rick Astley', 213, 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg'));
        $this->app->instance(VideoMetadataProvider::class, $fake);
        $user = User::factory()->create();

        $response = $this->store($user, 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=42');

        $resource = $user->resources()->sole();
        $response->assertRedirect(route('resources.show', $resource));
        $this->assertSame(ResourceType::Video, $resource->type);
        $this->assertSame(self::VIDEO_ID, $resource->youtube_video_id);
        $this->assertSame('Never Gonna Give You Up', $resource->title);
        $this->assertSame('Rick Astley', $resource->author);
        $this->assertSame(213, $resource->duration_seconds);
        $this->assertSame('https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg', $resource->thumbnail_url);
        $this->assertSame(MetadataStatus::Fetched, $resource->metadata_status);
        $this->assertSame(ResourceStatus::Pending, $resource->status);
        $this->assertSame([self::VIDEO_ID], $fake->calls);
    }

    public function test_the_request_does_not_call_any_external_service(): void
    {
        Queue::fake();
        $fake = FakeVideoMetadataProvider::succeeding();
        $this->app->instance(VideoMetadataProvider::class, $fake);
        $user = User::factory()->create();

        $this->store($user, 'https://youtu.be/dQw4w9WgXcQ');

        $resource = $user->resources()->sole();
        $this->assertSame(MetadataStatus::Pending, $resource->metadata_status);
        $this->assertSame([], $fake->calls);
        Queue::assertPushed(FetchVideoMetadata::class, fn (FetchVideoMetadata $job): bool => $job->resourceId === $resource->id);
    }

    public function test_url_variants_of_the_same_video_do_not_create_duplicates(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $this->store($user, 'https://www.youtube.com/watch?v=dQw4w9WgXcQ');
        $first = $user->resources()->sole();

        foreach (['https://youtu.be/dQw4w9WgXcQ', 'https://m.youtube.com/watch?v=dQw4w9WgXcQ&list=PL1', 'https://www.youtube.com/shorts/dQw4w9WgXcQ'] as $variant) {
            $this->store($user, $variant)->assertRedirect(route('resources.show', $first));
        }

        $this->assertSame(1, $user->resources()->count());
        Queue::assertPushed(FetchVideoMetadata::class, 1);
    }

    public function test_two_users_can_register_the_same_video(): void
    {
        Queue::fake();

        $this->store(User::factory()->create(), 'https://youtu.be/dQw4w9WgXcQ');
        $this->store(User::factory()->create(), 'https://youtu.be/dQw4w9WgXcQ');

        $this->assertSame(2, Resource::where('youtube_video_id', self::VIDEO_ID)->count());
    }

    public function test_without_an_api_key_the_oembed_fallback_fills_title_and_thumbnail_but_not_duration(): void
    {
        config(['deliberia.youtube.api_key' => null]);
        Http::fake(['www.youtube.com/oembed*' => Http::response([
            'title' => 'Video de oEmbed',
            'author_name' => 'Canal',
            'thumbnail_url' => 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg',
        ])]);
        $user = User::factory()->create();

        $this->store($user, 'https://www.youtube.com/watch?v=dQw4w9WgXcQ');

        $resource = $user->resources()->sole();
        $this->assertSame('Video de oEmbed', $resource->title);
        $this->assertNull($resource->duration_seconds);
        $this->assertSame(MetadataStatus::Fetched, $resource->metadata_status);
    }

    public function test_when_the_provider_keeps_failing_the_resource_ends_as_failed_and_stays_editable(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $this->store($user, 'https://www.youtube.com/watch?v=dQw4w9WgXcQ');
        $resource = $user->resources()->sole();

        $job = new FetchVideoMetadata($resource->id);

        try {
            $job->handle(FakeVideoMetadataProvider::failing());
            $this->fail('El proveedor debía fallar.');
        } catch (\Throwable $e) {
            $job->failed($e);
        }

        $resource->refresh();
        $this->assertSame(MetadataStatus::Failed, $resource->metadata_status);

        $this->actingAs($user)->put(route('resources.update', $resource), [
            'title' => 'Título manual',
            'duration_seconds' => 125,
            'thumbnail_url' => 'https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg',
            'status' => 'pending',
        ])->assertRedirect(route('resources.show', $resource));

        $resource->refresh();
        $this->assertSame('Título manual', $resource->title);
        $this->assertSame(125, $resource->duration_seconds);
    }

    public function test_a_failed_attempt_before_the_last_one_keeps_the_resource_pending(): void
    {
        Queue::fake();
        $resource = Resource::factory()->video(self::VIDEO_ID)->create(['metadata_status' => MetadataStatus::Pending]);

        try {
            (new FetchVideoMetadata($resource->id))->handle(FakeVideoMetadataProvider::failing());
        } catch (\Throwable) {
            // El worker reintentaría: failed() solo se ejecuta al agotar los intentos.
        }

        $this->assertSame(MetadataStatus::Pending, $resource->refresh()->metadata_status);
    }

    public function test_the_job_does_not_overwrite_fields_the_user_edited(): void
    {
        $this->app->instance(VideoMetadataProvider::class, FakeVideoMetadataProvider::succeeding(new VideoMetadata('Título de YouTube', 'Canal', 600, 'https://i.ytimg.com/a.jpg')));
        $resource = Resource::factory()->video(self::VIDEO_ID)->create([
            'title' => 'Mi título',
            'author' => null,
            'duration_seconds' => 99,
            'thumbnail_url' => null,
            'metadata_status' => MetadataStatus::Pending,
        ]);

        dispatch_sync(new FetchVideoMetadata($resource->id));

        $resource->refresh();
        $this->assertSame('Mi título', $resource->title);
        $this->assertSame(99, $resource->duration_seconds);
        $this->assertSame('Canal', $resource->author);
        $this->assertSame('https://i.ytimg.com/a.jpg', $resource->thumbnail_url);
        $this->assertSame(MetadataStatus::Fetched, $resource->metadata_status);
    }

    public function test_an_unsupported_domain_is_rejected_with_a_clear_message(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $this->store($user, 'https://vimeo.com/123456')
            ->assertSessionHasErrors(['url' => 'Dominio no soportado: solo se aceptan videos de YouTube.']);

        $this->assertSame(0, $user->resources()->count());
        Queue::assertNothingPushed();
    }

    public function test_a_youtube_url_that_is_not_a_video_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->store($user, 'https://www.youtube.com/feed/trending')
            ->assertSessionHasErrors(['url' => 'La URL no es un video de YouTube.']);

        $this->assertSame(0, $user->resources()->count());
    }

    public function test_host_spoofing_is_rejected(): void
    {
        $user = User::factory()->create();

        foreach (['https://youtube.com.evil.example.com/watch?v=dQw4w9WgXcQ', 'https://www.youtube.com@evil.example.com/watch?v=dQw4w9WgXcQ'] as $url) {
            $this->store($user, $url)->assertSessionHasErrors('url');
        }

        $this->assertSame(0, $user->resources()->count());
    }
}
