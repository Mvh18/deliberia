<?php

namespace Tests\Feature\Problems;

use App\Enums\Difficulty;
use App\Models\Attempt;
use App\Models\Concept;
use App\Models\Problem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProblemManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('problems.index'))->assertRedirect(route('login'));
    }

    public function test_the_index_lists_only_own_problems_filtered_by_difficulty_and_concept(): void
    {
        $user = User::factory()->create();
        $concept = Concept::factory()->for($user)->create();
        $easy = Problem::factory()->for($user)->create(['difficulty' => Difficulty::Easy]);
        $hard = Problem::factory()->for($user)->create(['difficulty' => Difficulty::Hard]);
        $hard->concepts()->attach($concept);
        Problem::factory()->create();

        $this->actingAs($user)->get(route('problems.index'))
            ->assertInertia(fn (Assert $page) => $page->component('problems/index')->has('problems.data', 2));

        $this->actingAs($user)->get(route('problems.index', ['difficulty' => 'easy']))
            ->assertInertia(fn (Assert $page) => $page->has('problems.data', 1)->where('problems.data.0.id', $easy->id));

        $this->actingAs($user)->get(route('problems.index', ['concept' => $concept->id]))
            ->assertInertia(fn (Assert $page) => $page->has('problems.data', 1)->where('problems.data.0.id', $hard->id));
    }

    public function test_the_pages_render(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create();

        $this->actingAs($user)->get(route('problems.create'))->assertInertia(fn (Assert $page) => $page->component('problems/create'));
        $this->actingAs($user)->get(route('problems.show', $problem))->assertInertia(fn (Assert $page) => $page->component('problems/show')->where('problem.id', $problem->id));
        $this->actingAs($user)->get(route('problems.edit', $problem))->assertInertia(fn (Assert $page) => $page->component('problems/edit'));
    }

    public function test_marking_a_problem_as_paid_is_shown_in_its_detail(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create();

        $this->actingAs($user)->put(route('problems.update', $problem), [
            'title' => $problem->title,
            'difficulty' => 'medium',
            'is_paid_only' => true,
        ])->assertRedirect();

        $this->actingAs($user)->get(route('problems.show', $problem))
            ->assertInertia(fn (Assert $page) => $page->where('problem.is_paid_only', true));
    }

    public function test_the_identity_of_a_problem_cannot_be_edited(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create(['slug' => 'two-sum', 'url' => 'https://leetcode.com/problems/two-sum/']);

        $this->actingAs($user)->put(route('problems.update', $problem), [
            'title' => 'X',
            'is_paid_only' => false,
            'slug' => 'other',
            'url' => 'https://leetcode.com/problems/other/',
        ])->assertRedirect();

        $problem->refresh();
        $this->assertSame('two-sum', $problem->slug);
        $this->assertSame('https://leetcode.com/problems/two-sum/', $problem->url);
    }

    public function test_concepts_are_associated_and_foreign_ones_rejected(): void
    {
        $user = User::factory()->create();
        $own = Concept::factory()->for($user)->create();
        $foreign = Concept::factory()->create();
        $problem = Problem::factory()->for($user)->create();

        $payload = ['title' => $problem->title, 'is_paid_only' => false];

        $this->actingAs($user)->put(route('problems.update', $problem), $payload + ['concept_ids' => [$own->id]]);
        $this->assertSame([$own->id], $problem->concepts()->pluck('concepts.id')->all());

        $this->actingAs($user)->put(route('problems.update', $problem), $payload);
        $this->assertSame(1, $problem->concepts()->count(), 'Sin la clave no se tocan.');

        $this->actingAs($user)->put(route('problems.update', $problem), $payload + ['concept_ids' => [$foreign->id]])
            ->assertSessionHasErrors('concept_ids.0');

        $this->actingAs($user)->put(route('problems.update', $problem), $payload + ['concept_ids' => ['']]);
        $this->assertSame(0, $problem->concepts()->count(), 'Vacía los quita todos.');
    }

    public function test_deleting_a_problem_removes_its_attempts_and_concept_links(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create();
        Attempt::factory()->for($problem)->count(2)->create();
        $problem->concepts()->attach(Concept::factory()->for($user)->create());
        $concept = Concept::first();

        $this->actingAs($user)->delete(route('problems.destroy', $problem))->assertRedirect(route('problems.index'));

        $this->assertModelMissing($problem);
        $this->assertSame(0, Attempt::count());
        $this->assertSame(0, DB::table('conceptables')->where('conceptable_type', 'problem')->count());
        $this->assertModelExists($concept);
    }

    public function test_the_concept_page_lists_its_problems(): void
    {
        $user = User::factory()->create();
        $concept = Concept::factory()->for($user)->create();
        $problem = Problem::factory()->for($user)->create();
        $problem->concepts()->attach($concept);

        $this->actingAs($user)->get(route('concepts.show', $concept))
            ->assertInertia(fn (Assert $page) => $page->has('concept.problems', 1)->where('concept.problems.0.id', $problem->id));
    }

    public function test_other_users_cannot_access_a_problem(): void
    {
        $owner = User::factory()->create();
        $problem = Problem::factory()->for($owner)->create();
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get(route('problems.show', $problem))->assertForbidden();
        $this->actingAs($intruder)->get(route('problems.edit', $problem))->assertForbidden();
        $this->actingAs($intruder)->put(route('problems.update', $problem), ['title' => 'x', 'is_paid_only' => false])->assertForbidden();
        $this->actingAs($intruder)->delete(route('problems.destroy', $problem))->assertForbidden();
        $this->assertModelExists($problem);
    }
}
