<?php

namespace Tests\Feature\Concepts;

use App\Models\Concept;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PrerequisiteTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    private function concept(string $name): Concept
    {
        return Concept::factory()->for($this->user)->create(['name' => $name]);
    }

    private function require(Concept $concept, Concept $prerequisite)
    {
        return $this->actingAs($this->user)
            ->post(route('concepts.prerequisites.store', $concept), ['prerequisite_id' => $prerequisite->id]);
    }

    public function test_a_valid_prerequisite_is_saved_and_shown_on_both_concepts(): void
    {
        $sliding = $this->concept('Sliding window');
        $pointers = $this->concept('Two pointers');

        $this->require($sliding, $pointers)->assertSessionHasNoErrors()->assertRedirect(route('concepts.show', $sliding));

        $this->actingAs($this->user)->get(route('concepts.show', $sliding))
            ->assertInertia(fn (Assert $page) => $page
                ->has('concept.prerequisites', 1)
                ->where('concept.prerequisites.0.name', 'Two pointers')
                ->has('available', 0));

        $this->actingAs($this->user)->get(route('concepts.show', $pointers))
            ->assertInertia(fn (Assert $page) => $page
                ->has('concept.dependents', 1)
                ->where('concept.dependents.0.name', 'Sliding window')
                ->has('available', 1));
    }

    public function test_adding_the_same_prerequisite_twice_is_idempotent(): void
    {
        $a = $this->concept('A');
        $b = $this->concept('B');

        $this->require($a, $b)->assertSessionHasNoErrors();
        $this->require($a, $b)->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('concept_prerequisites')->count());
    }

    public function test_a_concept_cannot_require_itself(): void
    {
        $a = $this->concept('A');

        $this->require($a, $a)->assertSessionHasErrors(['prerequisite_id' => 'Un concepto no puede ser prerrequisito de sí mismo.']);

        $this->assertSame(0, DB::table('concept_prerequisites')->count());
    }

    public function test_the_database_rejects_a_self_reference(): void
    {
        $a = $this->concept('A');

        $this->expectException(QueryException::class);

        DB::table('concept_prerequisites')->insert(['concept_id' => $a->id, 'prerequisite_id' => $a->id]);
    }

    public function test_a_direct_cycle_is_rejected(): void
    {
        $a = $this->concept('A');
        $b = $this->concept('B');
        $this->require($a, $b)->assertSessionHasNoErrors();

        $this->require($b, $a)->assertSessionHasErrors('prerequisite_id');

        $this->assertSame(1, DB::table('concept_prerequisites')->count());
    }

    public function test_an_indirect_cycle_is_rejected_with_a_message_naming_the_cycle(): void
    {
        $a = $this->concept('A');
        $b = $this->concept('B');
        $c = $this->concept('C');
        $this->require($a, $b)->assertSessionHasNoErrors();
        $this->require($b, $c)->assertSessionHasNoErrors();

        $this->require($c, $a)->assertSessionHasErrors([
            'prerequisite_id' => 'Crearía un ciclo: «A» ya depende, directa o indirectamente, de «C».',
        ]);

        $this->assertSame(2, DB::table('concept_prerequisites')->count());
    }

    public function test_a_long_chain_cycle_is_detected(): void
    {
        $chain = collect(range(1, 12))->map(fn (int $i): Concept => $this->concept("C{$i}"));

        foreach ($chain->slice(1) as $i => $concept) {
            $this->require($chain[$i - 1], $concept)->assertSessionHasNoErrors();
        }

        $this->require($chain->last(), $chain->first())->assertSessionHasErrors('prerequisite_id');
    }

    public function test_a_diamond_is_not_a_cycle(): void
    {
        [$a, $b, $c, $d] = [$this->concept('A'), $this->concept('B'), $this->concept('C'), $this->concept('D')];

        $this->require($a, $b)->assertSessionHasNoErrors();
        $this->require($a, $c)->assertSessionHasNoErrors();
        $this->require($b, $d)->assertSessionHasNoErrors();
        $this->require($c, $d)->assertSessionHasNoErrors();

        $this->assertSame(4, DB::table('concept_prerequisites')->count());
    }

    public function test_a_prerequisite_can_be_removed_and_added_back_in_the_other_direction(): void
    {
        $a = $this->concept('A');
        $b = $this->concept('B');
        $this->require($a, $b);

        $this->actingAs($this->user)->delete(route('concepts.prerequisites.destroy', [$a, $b]))
            ->assertRedirect(route('concepts.show', $a));
        $this->assertSame(0, DB::table('concept_prerequisites')->count());

        $this->require($b, $a)->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('concept_prerequisites')->count());
    }

    public function test_another_users_concept_cannot_be_used_as_a_prerequisite(): void
    {
        $mine = $this->concept('Mío');
        $foreign = Concept::factory()->create();

        $this->require($mine, $foreign)->assertSessionHasErrors('prerequisite_id');

        $this->assertSame(0, DB::table('concept_prerequisites')->count());
    }

    public function test_a_nonexistent_prerequisite_is_rejected(): void
    {
        $mine = $this->concept('Mío');

        $this->actingAs($this->user)
            ->post(route('concepts.prerequisites.store', $mine), ['prerequisite_id' => 999999])
            ->assertSessionHasErrors('prerequisite_id');
    }

    public function test_prerequisites_cannot_be_changed_on_another_users_concept(): void
    {
        $foreign = Concept::factory()->create();
        $other = Concept::factory()->for($foreign->user)->create();
        $foreign->prerequisites()->attach($other);
        $mine = $this->concept('Mío');

        $this->actingAs($this->user);

        $this->post(route('concepts.prerequisites.store', $foreign), ['prerequisite_id' => $mine->id])->assertForbidden();
        $this->delete(route('concepts.prerequisites.destroy', [$foreign, $other]))->assertForbidden();

        $this->assertSame(1, DB::table('concept_prerequisites')->count());
    }
}
