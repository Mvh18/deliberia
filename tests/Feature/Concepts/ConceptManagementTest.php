<?php

namespace Tests\Feature\Concepts;

use App\Enums\ConceptKind;
use App\Models\Concept;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ConceptManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $concept = Concept::factory()->create();

        $this->get(route('concepts.index'))->assertRedirect(route('login'));
        $this->post(route('concepts.store'), [])->assertRedirect(route('login'));
        $this->delete(route('concepts.destroy', $concept))->assertRedirect(route('login'));
    }

    public function test_a_pattern_can_be_created_and_listed_filtered_by_kind(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('concepts.store'), [
            'kind' => 'pattern',
            'name' => 'Two pointers',
            'description' => 'Dos índices que se acercan.',
        ])->assertRedirect();

        $concept = $user->concepts()->sole();
        $this->assertSame(ConceptKind::Pattern, $concept->kind);
        Concept::factory()->for($user)->create(['name' => 'Índices compuestos']);

        $this->actingAs($user)->get(route('concepts.index', ['kind' => 'pattern']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('concepts/index')
                ->has('concepts', 1)
                ->where('concepts.0.name', 'Two pointers'));

        $this->actingAs($user)->get(route('concepts.index'))
            ->assertInertia(fn (Assert $page) => $page->has('concepts', 2));
    }

    public function test_the_name_must_be_unique_per_user_ignoring_case(): void
    {
        $user = User::factory()->create();
        Concept::factory()->for($user)->pattern()->create(['name' => 'Two pointers']);

        $this->actingAs($user)->post(route('concepts.store'), ['kind' => 'pattern', 'name' => 'two POINTERS'])
            ->assertSessionHasErrors(['name' => 'Ya tienes un concepto con ese nombre.']);

        $this->assertSame(1, $user->concepts()->count());
    }

    public function test_two_users_can_use_the_same_name(): void
    {
        Concept::factory()->pattern()->create(['name' => 'Two pointers']);
        $other = User::factory()->create();

        $this->actingAs($other)->post(route('concepts.store'), ['kind' => 'pattern', 'name' => 'Two pointers'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $other->concepts()->count());
    }

    public function test_the_database_also_enforces_the_case_insensitive_unique_name(): void
    {
        $user = User::factory()->create();
        Concept::factory()->for($user)->create(['name' => 'BFS']);

        $this->expectException(QueryException::class);

        Concept::factory()->for($user)->create(['name' => 'bfs']);
    }

    public function test_a_concept_can_be_updated_keeping_its_own_name(): void
    {
        $user = User::factory()->create();
        $concept = Concept::factory()->for($user)->create(['name' => 'CQRS']);

        $this->actingAs($user)->put(route('concepts.update', $concept), [
            'kind' => 'pattern',
            'name' => 'cqrs',
            'description' => null,
        ])->assertSessionHasNoErrors()->assertRedirect(route('concepts.show', $concept));

        $concept->refresh();
        $this->assertSame('cqrs', $concept->name);
        $this->assertSame(ConceptKind::Pattern, $concept->kind);
    }

    public function test_renaming_to_another_existing_name_is_rejected(): void
    {
        $user = User::factory()->create();
        Concept::factory()->for($user)->create(['name' => 'BFS']);
        $concept = Concept::factory()->for($user)->create(['name' => 'DFS']);

        $this->actingAs($user)->put(route('concepts.update', $concept), ['kind' => 'concept', 'name' => 'bfs'])
            ->assertSessionHasErrors('name');
    }

    public function test_the_kind_must_be_valid(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('concepts.store'), ['kind' => 'topic', 'name' => 'X'])
            ->assertSessionHasErrors('kind');
    }

    public function test_deleting_a_concept_removes_its_links_but_not_the_linked_resources(): void
    {
        $user = User::factory()->create();
        $concept = Concept::factory()->for($user)->create();
        $other = Concept::factory()->for($user)->create();
        $resource = Resource::factory()->for($user)->create();
        $concept->prerequisites()->attach($other);
        $other->prerequisites()->attach(Concept::factory()->for($user)->create());
        $resource->concepts()->attach($concept);

        $this->actingAs($user)->delete(route('concepts.destroy', $concept))->assertRedirect(route('concepts.index'));

        $this->assertModelMissing($concept);
        $this->assertSame(0, DB::table('conceptables')->count());
        $this->assertSame(1, DB::table('concept_prerequisites')->count());
        $this->assertModelExists($resource);
    }

    public function test_another_users_concept_cannot_be_seen_edited_or_deleted(): void
    {
        $concept = Concept::factory()->create(['name' => 'Privado']);
        $this->actingAs(User::factory()->create());

        $this->get(route('concepts.show', $concept))->assertForbidden();
        $this->get(route('concepts.edit', $concept))->assertForbidden();
        $this->put(route('concepts.update', $concept), ['kind' => 'concept', 'name' => 'Hackeado'])->assertForbidden();
        $this->delete(route('concepts.destroy', $concept))->assertForbidden();

        $this->assertSame('Privado', $concept->refresh()->name);
    }

    public function test_the_list_only_contains_own_concepts(): void
    {
        $user = User::factory()->create();
        Concept::factory()->for($user)->create();
        Concept::factory()->count(2)->create();

        $this->actingAs($user)->get(route('concepts.index'))
            ->assertInertia(fn (Assert $page) => $page->has('concepts', 1));
    }

    public function test_the_detail_shows_associated_resources(): void
    {
        $user = User::factory()->create();
        $concept = Concept::factory()->for($user)->pattern()->create(['name' => 'Two pointers']);
        $resource = Resource::factory()->for($user)->create(['title' => 'Explicación']);
        $resource->concepts()->attach($concept);
        Resource::factory()->for($user)->create();

        $this->actingAs($user)->get(route('concepts.show', $concept))
            ->assertInertia(fn (Assert $page) => $page
                ->component('concepts/show')
                ->has('concept.resources', 1)
                ->where('concept.resources.0.id', $resource->id));
    }
}
