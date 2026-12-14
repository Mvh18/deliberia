<?php

namespace Tests\Feature\Resources;

use App\Enums\MetadataStatus;
use App\Enums\ResourceStatus;
use App\Enums\ResourceType;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ResourceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $resource = Resource::factory()->create();

        $this->get(route('resources.index'))->assertRedirect(route('login'));
        $this->get(route('resources.show', $resource))->assertRedirect(route('login'));
        $this->post(route('resources.store'), [])->assertRedirect(route('login'));
        $this->delete(route('resources.destroy', $resource))->assertRedirect(route('login'));
    }

    public function test_an_article_is_registered_without_any_network_request(): void
    {
        Http::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('resources.store'), [
            'type' => 'article',
            'url' => 'https://docs.example.org/indexes',
            'title' => 'Índices compuestos',
            'author' => 'Docs',
            'duration_seconds' => 900,
        ])->assertRedirect();

        $resource = $user->resources()->sole();
        $this->assertSame(ResourceType::Article, $resource->type);
        $this->assertSame('Índices compuestos', $resource->title);
        $this->assertSame(MetadataStatus::NotApplicable, $resource->metadata_status);
        $this->assertNull($resource->youtube_video_id);
        Http::assertNothingSent();
    }

    public function test_a_course_can_be_registered(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('resources.store'), [
            'type' => 'course',
            'url' => 'https://courses.example.org/sql',
            'title' => 'SQL avanzado',
        ])->assertRedirect();

        $this->assertSame(ResourceType::Course, $user->resources()->sole()->type);
    }

    public function test_articles_accept_any_https_domain_but_reject_other_schemes(): void
    {
        $user = User::factory()->create();

        foreach (['javascript:alert(1)', 'ftp://files.example.org/a.pdf', 'http://docs.example.org/a', 'not a url'] as $url) {
            $this->actingAs($user)->post(route('resources.store'), [
                'type' => 'article',
                'url' => $url,
                'title' => 'X',
            ])->assertSessionHasErrors('url');
        }

        $this->assertSame(0, $user->resources()->count());
    }

    public function test_an_article_requires_a_title(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('resources.store'), ['type' => 'article', 'url' => 'https://docs.example.org/a'])
            ->assertSessionHasErrors('title');
    }

    public function test_an_unknown_type_is_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('resources.store'), ['type' => 'podcast', 'url' => 'https://example.org', 'title' => 'X'])
            ->assertSessionHasErrors('type');
    }

    public function test_the_status_can_be_changed_at_any_time(): void
    {
        $user = User::factory()->create();
        $resource = Resource::factory()->for($user)->create();

        foreach (['in_progress', 'completed', 'pending'] as $status) {
            $this->actingAs($user)->put(route('resources.update', $resource), [
                'title' => $resource->title,
                'url' => $resource->url,
                'status' => $status,
            ])->assertRedirect();

            $this->assertSame($status, $resource->refresh()->status->value);
        }
    }

    public function test_an_invalid_status_is_rejected(): void
    {
        $user = User::factory()->create();
        $resource = Resource::factory()->for($user)->create();

        $this->actingAs($user)->put(route('resources.update', $resource), [
            'title' => $resource->title,
            'url' => $resource->url,
            'status' => 'done',
        ])->assertSessionHasErrors('status');
    }

    public function test_the_url_of_a_video_cannot_be_changed(): void
    {
        $user = User::factory()->create();
        $resource = Resource::factory()->for($user)->video('dQw4w9WgXcQ')->create();
        $url = $resource->url;

        $this->actingAs($user)->put(route('resources.update', $resource), [
            'title' => 'Nuevo',
            'url' => 'https://www.youtube.com/watch?v=aaaaaaaaaaa',
            'status' => 'pending',
        ])->assertRedirect();

        $this->assertSame($url, $resource->refresh()->url);
        $this->assertSame('dQw4w9WgXcQ', $resource->youtube_video_id);
    }

    public function test_the_list_shows_only_own_resources_and_filters_by_type_and_status(): void
    {
        $user = User::factory()->create();
        $article = Resource::factory()->for($user)->create(['title' => 'Mi artículo']);
        $video = Resource::factory()->for($user)->video()->completed()->create(['title' => 'Mi video']);
        Resource::factory()->create(['title' => 'Ajeno']);

        $this->actingAs($user)->get(route('resources.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('resources/index')
                ->has('resources.data', 2));

        $this->actingAs($user)->get(route('resources.index', ['type' => 'video']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('resources.data', 1)
                ->where('resources.data.0.id', $video->id));

        $this->actingAs($user)->get(route('resources.index', ['status' => ResourceStatus::Pending->value]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('resources.data', 1)
                ->where('resources.data.0.id', $article->id));
    }

    public function test_the_detail_page_renders_the_resource(): void
    {
        $user = User::factory()->create();
        $resource = Resource::factory()->for($user)->video()->create();

        $this->actingAs($user)->get(route('resources.show', $resource))
            ->assertInertia(fn (Assert $page) => $page
                ->component('resources/show')
                ->where('resource.id', $resource->id)
                ->where('resource.type', 'video'));
    }

    public function test_a_resource_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $resource = Resource::factory()->for($user)->create();

        $this->actingAs($user)->delete(route('resources.destroy', $resource))
            ->assertRedirect(route('resources.index'));

        $this->assertModelMissing($resource);
    }

    public function test_another_users_resource_cannot_be_seen_edited_or_deleted(): void
    {
        $owner = User::factory()->create();
        $resource = Resource::factory()->for($owner)->create(['title' => 'Privado']);
        $intruder = User::factory()->create();

        $this->actingAs($intruder);

        $this->get(route('resources.show', $resource))->assertForbidden();
        $this->get(route('resources.edit', $resource))->assertForbidden();
        $this->put(route('resources.update', $resource), ['title' => 'Hackeado', 'url' => $resource->url, 'status' => 'completed'])->assertForbidden();
        $this->delete(route('resources.destroy', $resource))->assertForbidden();

        $resource->refresh();
        $this->assertSame('Privado', $resource->title);
        $this->assertSame(ResourceStatus::Pending, $resource->status);
    }

    public function test_deleting_a_user_deletes_their_resources(): void
    {
        $user = User::factory()->create();
        Resource::factory()->for($user)->count(2)->create();

        $user->delete();

        $this->assertSame(0, Resource::count());
    }
}
