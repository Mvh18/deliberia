<?php

namespace Tests\Feature\Paths;

use App\Actions\Paths\AddPathItem;
use App\Enums\AttemptResult;
use App\Models\Attempt;
use App\Models\LearningPath;
use App\Models\Problem;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LearningPathTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    private function add(LearningPath $path, Resource|Problem $item): void
    {
        app(AddPathItem::class)->handle($path, $item);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('learning-paths.index'))->assertRedirect(route('login'));
    }

    public function test_a_path_can_be_created_edited_and_deleted_without_touching_its_items(): void
    {
        $this->actingAs($this->user)->post(route('learning-paths.store'), ['name' => 'Algoritmos para entrevistas', 'description' => 'NeetCode'])
            ->assertRedirect();

        $path = $this->user->learningPaths()->sole();
        $problem = Problem::factory()->for($this->user)->create();
        $this->add($path, $problem);

        $this->actingAs($this->user)->put(route('learning-paths.update', $path), ['name' => 'Renombrada'])->assertRedirect(route('learning-paths.show', $path));
        $this->assertSame('Renombrada', $path->refresh()->name);

        $this->actingAs($this->user)->delete(route('learning-paths.destroy', $path))->assertRedirect(route('learning-paths.index'));

        $this->assertModelMissing($path);
        $this->assertSame(0, DB::table('learning_path_items')->count());
        $this->assertModelExists($problem);
    }

    public function test_the_name_is_required(): void
    {
        $this->actingAs($this->user)->post(route('learning-paths.store'), ['name' => ''])->assertSessionHasErrors('name');
    }

    public function test_a_mixed_path_keeps_the_order_in_which_items_were_added(): void
    {
        $path = LearningPath::factory()->for($this->user)->create();
        $video = Resource::factory()->video()->for($this->user)->create(['title' => 'Video']);
        $problem = Problem::factory()->for($this->user)->create(['title' => 'Problema']);
        $article = Resource::factory()->for($this->user)->create(['title' => 'Artículo']);

        foreach ([$video, $problem, $article] as $item) {
            $this->actingAs($this->user)->post(route('learning-paths.items.store', $path), [
                'item_type' => $item instanceof Problem ? 'problem' : 'resource',
                'item_id' => $item->id,
            ])->assertRedirect(route('learning-paths.show', $path));
        }

        $this->actingAs($this->user)->get(route('learning-paths.show', $path))->assertInertia(fn (Assert $page) => $page
            ->component('learning-paths/show')
            ->where('items.0.title', 'Video')
            ->where('items.1.title', 'Problema')
            ->where('items.1.type', 'problem')
            ->where('items.2.title', 'Artículo'));
    }

    public function test_a_repeated_item_is_not_duplicated(): void
    {
        $path = LearningPath::factory()->for($this->user)->create();
        $problem = Problem::factory()->for($this->user)->create();
        $payload = ['item_type' => 'problem', 'item_id' => $problem->id];

        $this->actingAs($this->user)->post(route('learning-paths.items.store', $path), $payload);
        $this->actingAs($this->user)->post(route('learning-paths.items.store', $path), $payload)->assertRedirect();

        $this->assertSame(1, $path->items()->count());
    }

    public function test_the_same_item_can_be_in_two_paths_and_a_resource_and_problem_may_share_an_id(): void
    {
        $a = LearningPath::factory()->for($this->user)->create();
        $b = LearningPath::factory()->for($this->user)->create();
        $problem = Problem::factory()->for($this->user)->create();
        $resource = Resource::factory()->for($this->user)->create();

        $this->add($a, $problem);
        $this->add($b, $problem);
        $this->add($a, $resource);

        $this->assertSame(2, $a->items()->count());
        $this->assertSame(1, $b->items()->count());
    }

    public function test_the_percentage_counts_completed_resources_and_solved_problems(): void
    {
        $path = LearningPath::factory()->for($this->user)->create();
        $doneResource = Resource::factory()->completed()->for($this->user)->create();
        $pendingResource = Resource::factory()->for($this->user)->create();
        $solved = Problem::factory()->for($this->user)->create();
        $unsolved = Problem::factory()->for($this->user)->create();
        Attempt::factory()->for($solved)->create(['result' => AttemptResult::Failed]);
        Attempt::factory()->for($solved)->create(['result' => AttemptResult::Solved]);
        Attempt::factory()->for($unsolved)->create(['result' => AttemptResult::Partial]);

        foreach ([$doneResource, $pendingResource, $solved, $unsolved] as $item) {
            $this->add($path, $item);
        }

        $this->actingAs($this->user)->get(route('learning-paths.show', $path))->assertInertia(fn (Assert $page) => $page
            ->where('path.items_count', 4)
            ->where('path.completed_items_count', 2)
            ->where('path.progress', 50)
            ->where('items.0.completed', true)
            ->where('items.1.completed', false)
            ->where('items.2.completed', true)
            ->where('items.3.completed', false));

        $this->actingAs($this->user)->get(route('learning-paths.index'))->assertInertia(fn (Assert $page) => $page
            ->where('paths.0.progress', 50));
    }

    public function test_the_percentage_rounds_down_and_an_empty_path_is_zero(): void
    {
        $empty = LearningPath::factory()->for($this->user)->create();
        $thirds = LearningPath::factory()->for($this->user)->create();
        $this->add($thirds, Resource::factory()->completed()->for($this->user)->create());
        $this->add($thirds, Resource::factory()->for($this->user)->create());
        $this->add($thirds, Resource::factory()->for($this->user)->create());

        $this->actingAs($this->user)->get(route('learning-paths.show', $empty))
            ->assertInertia(fn (Assert $page) => $page->where('path.progress', 0)->has('items', 0));
        $this->actingAs($this->user)->get(route('learning-paths.show', $thirds))
            ->assertInertia(fn (Assert $page) => $page->where('path.progress', 33));
    }

    public function test_reordering_persists(): void
    {
        $path = LearningPath::factory()->for($this->user)->create();
        $items = collect(range(1, 3))->map(fn (int $n) => Resource::factory()->for($this->user)->create(['title' => "R{$n}"]));
        $items->each(fn (Resource $r) => $this->add($path, $r));
        $ids = $path->items()->pluck('id')->all();

        // El tercero pasa a la primera posición.
        $this->actingAs($this->user)->put(route('learning-paths.items.reorder', $path), ['ids' => [$ids[2], $ids[0], $ids[1]]])
            ->assertRedirect(route('learning-paths.show', $path));

        $this->actingAs($this->user)->get(route('learning-paths.show', $path))->assertInertia(fn (Assert $page) => $page
            ->where('items.0.title', 'R3')
            ->where('items.1.title', 'R1')
            ->where('items.2.title', 'R2'));
    }

    public function test_a_partial_or_repeated_order_is_rejected_and_changes_nothing(): void
    {
        $path = LearningPath::factory()->for($this->user)->create();
        foreach (range(1, 3) as $_) {
            $this->add($path, Resource::factory()->for($this->user)->create());
        }
        $ids = $path->items()->pluck('id')->all();

        $this->actingAs($this->user)->put(route('learning-paths.items.reorder', $path), ['ids' => [$ids[2], $ids[0]]])->assertSessionHasErrors('ids');
        $this->actingAs($this->user)->put(route('learning-paths.items.reorder', $path), ['ids' => [$ids[0], $ids[0], $ids[1]]])->assertSessionHasErrors('ids.1');
        $this->actingAs($this->user)->put(route('learning-paths.items.reorder', $path), ['ids' => [...$ids, 99999]])->assertSessionHasErrors('ids');

        $this->assertSame($ids, $path->items()->pluck('id')->all());
    }

    public function test_removing_an_item_does_not_delete_the_underlying_resource_or_problem(): void
    {
        $path = LearningPath::factory()->for($this->user)->create();
        $problem = Problem::factory()->for($this->user)->create();
        $resource = Resource::factory()->for($this->user)->create();
        $this->add($path, $problem);
        $this->add($path, $resource);
        $item = $path->items()->where('item_type', 'problem')->sole();

        $this->actingAs($this->user)->delete(route('learning-paths.items.destroy', [$path, $item]))->assertRedirect(route('learning-paths.show', $path));

        $this->assertSame(1, $path->items()->count());
        $this->assertModelExists($problem);
    }

    public function test_an_item_of_another_path_cannot_be_removed_through_this_one(): void
    {
        $mine = LearningPath::factory()->for($this->user)->create();
        $other = LearningPath::factory()->for($this->user)->create();
        $this->add($other, Resource::factory()->for($this->user)->create());

        $this->actingAs($this->user)->delete(route('learning-paths.items.destroy', [$mine, $other->items()->sole()]))->assertNotFound();

        $this->assertSame(1, $other->items()->count());
    }

    public function test_foreign_resources_and_problems_cannot_be_added(): void
    {
        $path = LearningPath::factory()->for($this->user)->create();
        $foreignProblem = Problem::factory()->create();
        $foreignResource = Resource::factory()->create();

        $this->actingAs($this->user)->post(route('learning-paths.items.store', $path), ['item_type' => 'problem', 'item_id' => $foreignProblem->id])
            ->assertSessionHasErrors('item_id');
        $this->actingAs($this->user)->post(route('learning-paths.items.store', $path), ['item_type' => 'resource', 'item_id' => $foreignResource->id])
            ->assertSessionHasErrors('item_id');
        $this->actingAs($this->user)->post(route('learning-paths.items.store', $path), ['item_type' => 'playlist', 'item_id' => 1])
            ->assertSessionHasErrors('item_type');

        $this->assertSame(0, $path->items()->count());
    }

    public function test_the_action_refuses_a_foreign_item_even_if_called_directly(): void
    {
        $path = LearningPath::factory()->for($this->user)->create();

        $this->expectException(ValidationException::class);

        $this->add($path, Problem::factory()->create());
    }

    public function test_deleting_a_resource_or_problem_removes_it_from_every_path(): void
    {
        $path = LearningPath::factory()->for($this->user)->create();
        $resource = Resource::factory()->for($this->user)->create();
        $problem = Problem::factory()->for($this->user)->create();
        $keep = Resource::factory()->for($this->user)->create();
        foreach ([$resource, $problem, $keep] as $item) {
            $this->add($path, $item);
        }

        $this->actingAs($this->user)->delete(route('resources.destroy', $resource));
        $this->actingAs($this->user)->delete(route('problems.destroy', $problem));

        $items = $path->items()->get();
        $this->assertCount(1, $items);
        $this->assertSame($keep->id, $items->sole()->item_id);
    }

    public function test_the_candidates_exclude_what_is_already_in_the_path_and_foreign_items(): void
    {
        $path = LearningPath::factory()->for($this->user)->create();
        $inPath = Problem::factory()->for($this->user)->create();
        $free = Problem::factory()->for($this->user)->create();
        Problem::factory()->create();
        $this->add($path, $inPath);

        $this->actingAs($this->user)->get(route('learning-paths.show', $path))->assertInertia(fn (Assert $page) => $page
            ->has('candidates.problems', 1)
            ->where('candidates.problems.0.id', $free->id));
    }

    public function test_only_own_paths_are_listed_and_foreign_access_is_forbidden(): void
    {
        $mine = LearningPath::factory()->for($this->user)->create();
        $foreign = LearningPath::factory()->create();
        $foreignItem = Resource::factory()->for($foreign->user)->create();
        $this->add($foreign, $foreignItem);
        $ownResource = Resource::factory()->for($this->user)->create();

        $this->actingAs($this->user)->get(route('learning-paths.index'))->assertInertia(fn (Assert $page) => $page
            ->has('paths', 1)->where('paths.0.id', $mine->id));

        $this->actingAs($this->user)->get(route('learning-paths.show', $foreign))->assertForbidden();
        $this->actingAs($this->user)->get(route('learning-paths.edit', $foreign))->assertForbidden();
        $this->actingAs($this->user)->put(route('learning-paths.update', $foreign), ['name' => 'x'])->assertForbidden();
        $this->actingAs($this->user)->delete(route('learning-paths.destroy', $foreign))->assertForbidden();
        $this->actingAs($this->user)->post(route('learning-paths.items.store', $foreign), ['item_type' => 'resource', 'item_id' => $ownResource->id])->assertForbidden();
        $this->actingAs($this->user)->put(route('learning-paths.items.reorder', $foreign), ['ids' => [$foreign->items()->sole()->id]])->assertForbidden();
        $this->actingAs($this->user)->delete(route('learning-paths.items.destroy', [$foreign, $foreign->items()->sole()]))->assertForbidden();

        $this->assertModelExists($foreign);
        $this->assertSame(1, $foreign->items()->count());
    }
}
