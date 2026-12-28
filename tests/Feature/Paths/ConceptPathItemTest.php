<?php

namespace Tests\Feature\Paths;

use App\Actions\Paths\AddPathItem;
use App\Enums\ConceptLevel;
use App\Models\Attempt;
use App\Models\Concept;
use App\Models\LearningPath;
use App\Models\Problem;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ConceptPathItemTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private LearningPath $path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->path = LearningPath::factory()->for($this->user)->create();
        $this->actingAs($this->user);
    }

    private function add(Resource|Problem|Concept ...$items): void
    {
        foreach ($items as $item) {
            app(AddPathItem::class)->handle($this->path, $item);
        }
    }

    public function test_a_path_mixes_the_three_types_in_order_and_shows_level_and_target(): void
    {
        $resource = Resource::factory()->for($this->user)->create(['title' => 'Artículo']);
        $concept = Concept::factory()->for($this->user)->pattern()->level(ConceptLevel::Understand)->create(['name' => 'BFS']);
        $problem = Problem::factory()->for($this->user)->create(['title' => 'Problema']);

        foreach (['resource' => $resource, 'concept' => $concept, 'problem' => $problem] as $type => $item) {
            $this->post(route('learning-paths.items.store', $this->path), ['item_type' => $type, 'item_id' => $item->id])
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('learning-paths.show', $this->path));
        }

        $this->get(route('learning-paths.show', $this->path))->assertInertia(fn (Assert $page) => $page
            ->has('items', 3)
            ->where('items.0.title', 'Artículo')
            ->where('items.1', [
                'id' => $concept->pathItems()->sole()->id,
                'type' => 'concept',
                'item_id' => $concept->id,
                'title' => 'BFS',
                'subtype' => 'pattern',
                'completed' => false,
                'level' => 2,
                'target_level' => 3,
            ])
            ->where('items.2.title', 'Problema'));
    }

    #[DataProvider('levels')]
    public function test_a_concept_counts_when_its_level_reaches_the_target(?ConceptLevel $level, int $progress): void
    {
        $this->add(Concept::factory()->for($this->user)->level($level, ConceptLevel::Apply)->create());

        $this->get(route('learning-paths.show', $this->path))->assertInertia(fn (Assert $page) => $page
            ->where('path.progress', $progress)
            ->where('items.0.completed', $progress === 100));
        $this->get(route('learning-paths.index'))->assertInertia(fn (Assert $page) => $page
            ->where('paths.0.progress', $progress));
    }

    /**
     * @return array<string, array{ConceptLevel|null, int}>
     */
    public static function levels(): array
    {
        return [
            'not started' => [null, 0],
            'below the target' => [ConceptLevel::Understand, 0],
            'at the target' => [ConceptLevel::Apply, 100],
            'above the target' => [ConceptLevel::Defend, 100],
        ];
    }

    public function test_lowering_the_target_updates_the_progress(): void
    {
        $concept = Concept::factory()->for($this->user)->level(ConceptLevel::Understand)->create();
        $this->add($concept);

        $this->put(route('concepts.update', $concept), [
            'kind' => 'concept', 'name' => $concept->name, 'level' => '2', 'target_level' => '2',
        ])->assertSessionHasNoErrors();

        $this->get(route('learning-paths.show', $this->path))
            ->assertInertia(fn (Assert $page) => $page->where('path.progress', 100));
    }

    public function test_the_percentage_matches_the_completed_flags_of_the_items(): void
    {
        foreach ([null, ...ConceptLevel::cases()] as $level) {
            foreach (ConceptLevel::cases() as $target) {
                $this->add(Concept::factory()->for($this->user)->level($level, $target)->create());
            }
        }

        $solved = Problem::factory()->for($this->user)->create();
        Attempt::factory()->for($solved)->create();
        $this->add($solved, Resource::factory()->for($this->user)->create());

        $props = $this->get(route('learning-paths.show', $this->path))->viewData('page')['props'];
        $flags = collect($props['items'])->where('completed', true)->count();

        // De las 20 combinaciones de nivel y objetivo, 10 alcanzan el objetivo; más el problema resuelto.
        $this->assertSame(11, $flags);
        $this->assertSame($flags, $props['path']['completed_items_count']);
        $this->assertSame(22, $props['path']['items_count']);
    }

    public function test_a_repeated_concept_is_not_duplicated(): void
    {
        $concept = Concept::factory()->for($this->user)->create();
        $payload = ['item_type' => 'concept', 'item_id' => $concept->id];

        $this->post(route('learning-paths.items.store', $this->path), $payload);
        $this->post(route('learning-paths.items.store', $this->path), $payload)->assertSessionHasNoErrors();

        $this->assertSame(1, $this->path->items()->count());
    }

    public function test_reordering_a_mixed_path_persists(): void
    {
        $this->add(
            Resource::factory()->for($this->user)->create(['title' => 'Recurso']),
            Problem::factory()->for($this->user)->create(['title' => 'Problema']),
            Concept::factory()->for($this->user)->create(['name' => 'Concepto']),
        );
        $ids = $this->path->items()->pluck('id')->all();

        $this->put(route('learning-paths.items.reorder', $this->path), ['ids' => [$ids[2], $ids[0], $ids[1]]])
            ->assertSessionHasNoErrors();

        $this->get(route('learning-paths.show', $this->path))->assertInertia(fn (Assert $page) => $page
            ->where('items.0.title', 'Concepto')
            ->where('items.1.title', 'Recurso')
            ->where('items.2.title', 'Problema'));
    }

    public function test_removing_a_concept_from_the_path_does_not_delete_it(): void
    {
        $concept = Concept::factory()->for($this->user)->create();
        $this->add($concept);

        $this->delete(route('learning-paths.items.destroy', [$this->path, $this->path->items()->sole()]))->assertRedirect();

        $this->assertSame(0, $this->path->items()->count());
        $this->assertModelExists($concept);
    }

    public function test_an_unknown_type_is_rejected_and_never_treated_as_a_resource(): void
    {
        $resource = Resource::factory()->for($this->user)->create();

        $this->post(route('learning-paths.items.store', $this->path), ['item_type' => 'note', 'item_id' => $resource->id])
            ->assertSessionHasErrors('item_type')
            ->assertSessionDoesntHaveErrors('item_id');

        $this->assertSame(0, $this->path->items()->count());
    }

    public function test_a_foreign_concept_cannot_be_added(): void
    {
        $this->post(route('learning-paths.items.store', $this->path), [
            'item_type' => 'concept', 'item_id' => Concept::factory()->create()->id,
        ])->assertSessionHasErrors('item_id');

        $this->assertSame(0, $this->path->items()->count());
    }

    public function test_the_candidates_are_own_concepts_not_yet_in_the_path(): void
    {
        $free = Concept::factory()->for($this->user)->create();
        Concept::factory()->create();
        $this->add(Concept::factory()->for($this->user)->create());

        $this->get(route('learning-paths.show', $this->path))->assertInertia(fn (Assert $page) => $page
            ->has('candidates.concepts', 1)
            ->where('candidates.concepts.0.id', $free->id));
    }

    public function test_the_number_of_queries_does_not_grow_with_the_number_of_items(): void
    {
        $this->addOneOfEach(2);
        $few = $this->countQueries();

        $this->addOneOfEach(4);

        $this->assertSame($few, $this->countQueries());
    }

    private function addOneOfEach(int $times): void
    {
        foreach (range(1, $times) as $_) {
            $this->add(
                Resource::factory()->for($this->user)->create(),
                Problem::factory()->for($this->user)->create(),
                Concept::factory()->for($this->user)->create(),
            );
        }
    }

    private function countQueries(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('learning-paths.show', $this->path))->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
