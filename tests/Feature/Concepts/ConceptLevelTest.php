<?php

namespace Tests\Feature\Concepts;

use App\Enums\ConceptLevel;
use App\Models\Concept;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ConceptLevelTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_concept_is_not_started_and_targets_apply_by_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('concepts.store'), ['kind' => 'concept', 'name' => 'CQRS'])
            ->assertSessionHasNoErrors();

        $concept = $user->concepts()->sole();
        $this->assertNull($concept->level);
        $this->assertSame(ConceptLevel::Apply, $concept->target_level);
    }

    public function test_level_and_target_can_be_set_when_creating(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('concepts.store'), [
            'kind' => 'concept', 'name' => 'CQRS', 'level' => '1', 'target_level' => '2',
        ])->assertSessionHasNoErrors();

        $concept = $user->concepts()->sole();
        $this->assertSame(ConceptLevel::Know, $concept->level);
        $this->assertSame(ConceptLevel::Understand, $concept->target_level);
    }

    public function test_edited_level_and_target_are_shown_in_the_list_and_the_detail(): void
    {
        $user = User::factory()->create();
        $concept = Concept::factory()->for($user)->create();

        $this->actingAs($user)->put(route('concepts.update', $concept), [
            'kind' => 'concept', 'name' => $concept->name, 'level' => '2', 'target_level' => '4',
        ])->assertSessionHasNoErrors();

        $this->get(route('concepts.index'))->assertInertia(fn (Assert $page) => $page
            ->where('concepts.0.level', 2)
            ->where('concepts.0.target_level', 4));
        $this->get(route('concepts.show', $concept))->assertInertia(fn (Assert $page) => $page
            ->where('concept.level', 2)
            ->where('concept.target_level', 4));
    }

    public function test_a_concept_can_go_back_to_not_started(): void
    {
        $user = User::factory()->create();
        $concept = Concept::factory()->for($user)->level(ConceptLevel::Apply)->create();

        $this->actingAs($user)->put(route('concepts.update', $concept), [
            'kind' => 'concept', 'name' => $concept->name, 'level' => 'none', 'target_level' => '3',
        ])->assertSessionHasNoErrors();

        $this->assertNull($concept->refresh()->level);
    }

    #[DataProvider('invalidLevels')]
    public function test_values_outside_the_scale_are_rejected(string $field, string $value): void
    {
        $user = User::factory()->create();
        $concept = Concept::factory()->for($user)->level(ConceptLevel::Know, ConceptLevel::Defend)->create();
        $data = ['kind' => 'concept', 'name' => $concept->name, 'level' => '2', 'target_level' => '3'];

        $this->actingAs($user)->put(route('concepts.update', $concept), [...$data, $field => $value])
            ->assertSessionHasErrors($field);
        $this->post(route('concepts.store'), [...$data, 'name' => 'Otro', $field => $value])
            ->assertSessionHasErrors($field);

        $concept->refresh();
        $this->assertSame(ConceptLevel::Know, $concept->level);
        $this->assertSame(ConceptLevel::Defend, $concept->target_level);
        $this->assertSame(1, $user->concepts()->count());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidLevels(): array
    {
        return [
            'level above the scale' => ['level', '5'],
            'level below the scale' => ['level', '0'],
            'level is not a number' => ['level', 'apply'],
            'target above the scale' => ['target_level', '5'],
            'empty target' => ['target_level', ''],
            'target cannot be not started' => ['target_level', 'none'],
        ];
    }

    #[DataProvider('invalidColumns')]
    public function test_the_database_also_enforces_the_scale(string $column): void
    {
        $concept = Concept::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('concepts')->where('id', $concept->id)->update([$column => 5]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidColumns(): array
    {
        return ['level' => ['level'], 'target' => ['target_level']];
    }

    public function test_concepts_created_before_the_migration_stay_valid_and_editable(): void
    {
        $user = User::factory()->create();
        /** @var Migration $migration */
        $migration = require database_path('migrations/2026_12_27_100000_add_levels_to_concepts_table.php');

        $this->assertTrue(method_exists($migration, 'down') && method_exists($migration, 'up'));
        $migration->down();
        $this->assertFalse(Schema::hasColumn('concepts', 'level'));
        $id = DB::table('concepts')->insertGetId(['user_id' => $user->id, 'kind' => 'pattern', 'name' => 'BFS']);
        $migration->up();

        $concept = Concept::findOrFail($id);
        $this->assertNull($concept->level);
        $this->assertSame(ConceptLevel::Apply, $concept->target_level);

        $this->actingAs($user)->put(route('concepts.update', $concept), [
            'kind' => 'pattern', 'name' => 'BFS', 'level' => '3', 'target_level' => '3',
        ])->assertSessionHasNoErrors();

        $this->assertSame(ConceptLevel::Apply, $concept->refresh()->level);
    }

    public function test_a_concept_is_completed_when_its_level_reaches_the_target(): void
    {
        $this->assertFalse(Concept::factory()->make()->isCompleted());
        $this->assertFalse(Concept::factory()->level(ConceptLevel::Understand)->make()->isCompleted());
        $this->assertTrue(Concept::factory()->level(ConceptLevel::Apply)->make()->isCompleted());
        $this->assertTrue(Concept::factory()->level(ConceptLevel::Defend)->make()->isCompleted());
    }
}
