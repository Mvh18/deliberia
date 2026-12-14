<?php

namespace Tests\Feature\Concepts;

use App\Integrations\Metadata\VideoMetadataProvider;
use App\Models\Concept;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Fakes\FakeVideoMetadataProvider;
use Tests\TestCase;

class ConceptAssociationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->app->instance(VideoMetadataProvider::class, FakeVideoMetadataProvider::succeeding());
    }

    /**
     * @return array<string, mixed>
     */
    private function articleData(array $extra = []): array
    {
        return ['type' => 'article', 'url' => 'https://docs.example.org/a', 'title' => 'Artículo', ...$extra];
    }

    private function update(Resource $resource, array $extra = [])
    {
        return $this->actingAs($this->user)->put(route('resources.update', $resource), [
            'title' => $resource->title,
            'url' => $resource->url,
            'status' => 'pending',
            ...$extra,
        ]);
    }

    public function test_concepts_can_be_associated_when_registering_an_article(): void
    {
        $a = Concept::factory()->for($this->user)->create();
        $b = Concept::factory()->for($this->user)->create();

        $this->actingAs($this->user)->post(route('resources.store'), $this->articleData(['concept_ids' => [$a->id, $b->id]]))
            ->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing([$a->id, $b->id], $this->user->resources()->sole()->concepts()->pluck('concepts.id')->all());
    }

    public function test_concepts_can_be_associated_when_registering_a_video(): void
    {
        $concept = Concept::factory()->for($this->user)->pattern()->create();

        $this->actingAs($this->user)->post(route('resources.store'), [
            'type' => 'video',
            'url' => 'https://youtu.be/dQw4w9WgXcQ',
            'concept_ids' => [$concept->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame([$concept->id], $this->user->resources()->sole()->concepts()->pluck('concepts.id')->all());
    }

    public function test_registering_an_existing_video_adds_concepts_without_removing_the_old_ones(): void
    {
        $old = Concept::factory()->for($this->user)->create();
        $new = Concept::factory()->for($this->user)->create();
        $resource = Resource::factory()->for($this->user)->video('dQw4w9WgXcQ')->create();
        $resource->concepts()->attach($old);

        $this->actingAs($this->user)->post(route('resources.store'), [
            'type' => 'video',
            'url' => 'https://youtu.be/dQw4w9WgXcQ',
            'concept_ids' => [$new->id],
        ]);

        $this->assertSame(1, $this->user->resources()->count());
        $this->assertEqualsCanonicalizing([$old->id, $new->id], $resource->concepts()->pluck('concepts.id')->all());
    }

    public function test_updating_replaces_the_associated_concepts(): void
    {
        $old = Concept::factory()->for($this->user)->create();
        $new = Concept::factory()->for($this->user)->create();
        $resource = Resource::factory()->for($this->user)->create();
        $resource->concepts()->attach($old);

        $this->update($resource, ['concept_ids' => [$new->id]])->assertSessionHasNoErrors();

        $this->assertSame([$new->id], $resource->concepts()->pluck('concepts.id')->all());
    }

    public function test_an_update_without_the_concept_ids_key_keeps_the_concepts(): void
    {
        $concept = Concept::factory()->for($this->user)->create();
        $resource = Resource::factory()->for($this->user)->create();
        $resource->concepts()->attach($concept);

        $this->update($resource, ['status' => 'completed'])->assertSessionHasNoErrors();

        $this->assertSame([$concept->id], $resource->concepts()->pluck('concepts.id')->all());
    }

    public function test_an_update_with_an_empty_concept_list_removes_them_all(): void
    {
        $concept = Concept::factory()->for($this->user)->create();
        $resource = Resource::factory()->for($this->user)->create();
        $resource->concepts()->attach($concept);

        // El formulario envía siempre un `concept_ids[]` vacío para poder quitar todos.
        $this->update($resource, ['concept_ids' => ['']])->assertSessionHasNoErrors();

        $this->assertSame(0, $resource->concepts()->count());
    }

    public function test_another_users_concept_cannot_be_associated(): void
    {
        $foreign = Concept::factory()->create();
        $resource = Resource::factory()->for($this->user)->create();

        $this->update($resource, ['concept_ids' => [$foreign->id]])->assertSessionHasErrors('concept_ids.0');
        $this->actingAs($this->user)->post(route('resources.store'), $this->articleData(['concept_ids' => [$foreign->id]]))
            ->assertSessionHasErrors('concept_ids.0');

        $this->assertSame(0, DB::table('conceptables')->count());
        $this->assertSame(1, $this->user->resources()->count());
    }

    public function test_deleting_a_resource_removes_its_concept_links_but_not_the_concept(): void
    {
        $concept = Concept::factory()->for($this->user)->create();
        $resource = Resource::factory()->for($this->user)->create();
        $resource->concepts()->attach($concept);
        $other = Resource::factory()->for($this->user)->create();
        $other->concepts()->attach($concept);

        $this->actingAs($this->user)->delete(route('resources.destroy', $resource));

        $this->assertSame(1, DB::table('conceptables')->count());
        $this->assertModelExists($concept);
    }

    public function test_the_resource_pages_expose_the_concept_options_and_the_current_ones(): void
    {
        $concept = Concept::factory()->for($this->user)->create(['name' => 'Índices']);
        Concept::factory()->create();
        $resource = Resource::factory()->for($this->user)->create();
        $resource->concepts()->attach($concept);

        $this->actingAs($this->user)->get(route('resources.create'))
            ->assertInertia(fn (Assert $page) => $page->has('concepts', 1));

        $this->actingAs($this->user)->get(route('resources.edit', $resource))
            ->assertInertia(fn (Assert $page) => $page
                ->has('concepts', 1)
                ->where('resource.concepts.0.name', 'Índices'));

        $this->actingAs($this->user)->get(route('resources.show', $resource))
            ->assertInertia(fn (Assert $page) => $page->has('resource.concepts', 1));
    }
}
