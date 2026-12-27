<?php

namespace Tests\Feature\Concepts;

use App\Actions\Concepts\DeleteConcept;
use App\Models\Attempt;
use App\Models\Concept;
use App\Models\LearningPath;
use App\Models\LearningPathItem;
use App\Models\Note;
use App\Models\Problem;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class DeleteConceptTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_concept_leaves_no_orphans_and_keeps_everything_else(): void
    {
        $user = User::factory()->create();
        $concept = Concept::factory()->for($user)->pattern()->create();
        $other = Concept::factory()->for($user)->create();
        $resource = Resource::factory()->for($user)->create();
        $problem = Problem::factory()->for($user)->create();
        $attempt = Attempt::factory()->for($problem)->create(['pattern_id' => $concept->id]);
        $paths = LearningPath::factory()->count(2)->for($user)->create();

        foreach ($paths as $path) {
            $this->addToPath($path, $concept, 1);
            $this->addToPath($path, $resource, 2);
            $this->addToPath($path, $other, 3);
        }

        $concept->notes()->create(['body' => 'Se borra']);
        $other->notes()->create(['body' => 'Se queda']);
        $resource->notes()->create(['body' => 'Se queda']);
        $concept->prerequisites()->attach($other);
        $other->prerequisites()->attach(Concept::factory()->for($user)->create());
        $resource->concepts()->attach([$concept->id, $other->id]);
        $problem->concepts()->attach($concept);

        $this->actingAs($user)->delete(route('concepts.destroy', $concept))->assertRedirect(route('concepts.index'));

        $this->assertModelMissing($concept);
        $this->assertSame(0, LearningPathItem::where('item_type', 'concept')->where('item_id', $concept->id)->count());
        $this->assertSame(0, Note::where('notable_type', 'concept')->where('notable_id', $concept->id)->count());
        $this->assertSame(0, DB::table('conceptables')->where('concept_id', $concept->id)->count());
        $this->assertSame(1, DB::table('concept_prerequisites')->count());

        $this->assertModelExists($resource);
        $this->assertModelExists($problem);
        $this->assertNull($attempt->refresh()->pattern_id);
        $this->assertSame(2, Note::count());
        $paths->each(fn (LearningPath $path) => $this->assertSame(2, $path->items()->count()));
    }

    public function test_only_rows_of_type_concept_with_that_id_are_deleted(): void
    {
        $user = User::factory()->create();
        $concept = Concept::factory()->for($user)->create();
        // Mismo id que el concepto, pero de otro tipo.
        $resource = Resource::factory()->for($user)->create(['id' => $concept->id]);
        $path = LearningPath::factory()->for($user)->create();
        $this->addToPath($path, $resource, 1);
        $resource->notes()->create(['body' => 'Se queda']);

        app(DeleteConcept::class)->handle($concept);

        $this->assertSame(1, $path->items()->count());
        $this->assertSame(1, $resource->notes()->count());
    }

    public function test_nothing_is_deleted_if_one_of_the_operations_fails(): void
    {
        $concept = Concept::factory()->create();
        $path = LearningPath::factory()->for($concept->user)->create();
        $this->addToPath($path, $concept, 1);
        $concept->notes()->create(['body' => 'Nota']);
        // Falla en el último paso, cuando ya se han borrado los elementos de ruta y las notas.
        Concept::deleting(fn () => throw new RuntimeException('Fallo simulado'));

        try {
            app(DeleteConcept::class)->handle($concept);
            $this->fail('El borrado debía fallar.');
        } catch (RuntimeException $e) {
            $this->assertSame('Fallo simulado', $e->getMessage());
        }

        $this->assertModelExists($concept);
        $this->assertSame(1, $concept->pathItems()->count());
        $this->assertSame(1, $concept->notes()->count());
    }

    public function test_the_migration_refuses_to_roll_back_while_there_are_concept_rows(): void
    {
        $concept = Concept::factory()->create();
        $concept->notes()->create(['body' => 'Nota']);
        $this->addToPath(LearningPath::factory()->for($concept->user)->create(), $concept, 1);

        try {
            $this->migrate('down');
            $this->fail('El rollback debía detenerse.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('hay 1 elementos de ruta y 1 notas de conceptos', $e->getMessage());
        }

        $this->assertSame(1, $concept->notes()->count());
        $this->assertSame(1, $concept->pathItems()->count());
    }

    public function test_the_migration_rolls_back_without_concept_rows(): void
    {
        $concept = Concept::factory()->create();

        $this->migrate('down');

        try {
            DB::transaction(fn () => $concept->notes()->create(['body' => 'Nota']));
            $this->fail('La base de datos debía rechazar la nota.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('notes_notable_type_check', $e->getMessage());
        }

        $this->migrate('up');

        $this->assertModelExists($concept->notes()->create(['body' => 'Nota']));
    }

    private function addToPath(LearningPath $path, Concept|Resource $item, int $position): void
    {
        $item->pathItems()->make(['position' => $position])->learningPath()->associate($path)->save();
    }

    private function migrate(string $direction): void
    {
        $migration = require database_path('migrations/2026_12_27_110000_allow_concepts_in_polymorphic_tables.php');

        $migration->{$direction}();
    }
}
