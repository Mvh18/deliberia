<?php

namespace Tests\Feature\Problems;

use App\Enums\AttemptResult;
use App\Models\Attempt;
use App\Models\Concept;
use App\Models\Problem;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AttemptTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'result' => 'solved',
            'duration_minutes' => 25,
            'self_rating' => 3,
            'used_hint' => false,
            'language' => 'Python',
            ...$overrides,
        ];
    }

    public function test_a_valid_attempt_is_stored_against_the_problem(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create();

        $this->actingAs($user)->post(route('problems.attempts.store', $problem), $this->payload())
            ->assertRedirect(route('problems.show', $problem));

        $attempt = $problem->attempts()->sole();
        $this->assertSame(AttemptResult::Solved, $attempt->result);
        $this->assertSame(25, $attempt->duration_minutes);
        $this->assertSame(3, $attempt->self_rating);
        $this->assertFalse($attempt->used_hint);
        $this->assertSame('Python', $attempt->language);
        $this->assertTrue($attempt->attempted_at->diffInSeconds(now(), true) < 60, 'Por defecto, ahora.');
    }

    public function test_self_rating_outside_1_to_4_is_rejected(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create();

        foreach ([0, 5, -1] as $rating) {
            $this->actingAs($user)->post(route('problems.attempts.store', $problem), $this->payload(['self_rating' => $rating]))
                ->assertSessionHasErrors('self_rating');
        }

        $this->assertSame(0, $problem->attempts()->count());
    }

    public function test_the_database_also_rejects_a_rating_out_of_range(): void
    {
        $problem = Problem::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('attempts')->insert([
            'problem_id' => $problem->id, 'result' => 'solved', 'duration_minutes' => 1, 'self_rating' => 5,
            'language' => 'Python', 'attempted_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_required_fields_and_enums_are_validated(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create();

        $this->actingAs($user)->post(route('problems.attempts.store', $problem), ['result' => 'won'])
            ->assertSessionHasErrors(['result', 'duration_minutes', 'self_rating', 'used_hint', 'language']);
    }

    public function test_the_full_journal_is_stored_and_shown(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create();
        $pattern = Concept::factory()->pattern()->for($user)->create(['name' => 'Two pointers']);

        $this->actingAs($user)->post(route('problems.attempts.store', $problem), $this->payload([
            'approach' => 'Dos punteros desde los extremos',
            'time_complexity' => 'O(n)',
            'space_complexity' => 'O(1)',
            'pattern_id' => $pattern->id,
            'mistakes' => 'Olvidé el caso vacío',
            'code' => "def f(a):\n    return a",
        ]))->assertRedirect();

        $this->actingAs($user)->get(route('problems.show', $problem))->assertInertia(fn (Assert $page) => $page
            ->where('attempts.0.approach', 'Dos punteros desde los extremos')
            ->where('attempts.0.time_complexity', 'O(n)')
            ->where('attempts.0.space_complexity', 'O(1)')
            ->where('attempts.0.pattern.name', 'Two pointers')
            ->where('attempts.0.mistakes', 'Olvidé el caso vacío')
            ->where('attempts.0.code', "def f(a):\n    return a"));
    }

    public function test_code_is_stored_verbatim_as_text_and_never_executed(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create();
        $code = "<script>alert(1)</script>\n<?php system('id'); ?>";

        $this->actingAs($user)->post(route('problems.attempts.store', $problem), $this->payload(['code' => $code]))->assertRedirect();

        $this->assertSame($code, $problem->attempts()->sole()->code);
        // El JSON de Inertia escapa los caracteres peligrosos; React lo pinta como texto en <pre><code>.
        $response = $this->actingAs($user)->get(route('problems.show', $problem));
        $this->assertStringNotContainsString('<script>alert(1)</script>', $response->getContent());
    }

    public function test_the_history_is_ordered_from_newest_to_oldest(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create();
        $middle = Attempt::factory()->for($problem)->create(['attempted_at' => now()->subDays(5)]);
        $oldest = Attempt::factory()->for($problem)->create(['attempted_at' => now()->subDays(10)]);
        $newest = Attempt::factory()->for($problem)->create(['attempted_at' => now()->subDay()]);

        $this->actingAs($user)->get(route('problems.show', $problem))->assertInertia(fn (Assert $page) => $page
            ->where('attempts.0.id', $newest->id)
            ->where('attempts.1.id', $middle->id)
            ->where('attempts.2.id', $oldest->id));
    }

    public function test_the_pattern_must_be_an_own_pattern_concept(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create();
        $foreignPattern = Concept::factory()->pattern()->create();
        $plainConcept = Concept::factory()->for($user)->create();

        foreach ([$foreignPattern->id, $plainConcept->id, 99999] as $id) {
            $this->actingAs($user)->post(route('problems.attempts.store', $problem), $this->payload(['pattern_id' => $id]))
                ->assertSessionHasErrors('pattern_id');
        }

        $this->assertSame(0, $problem->attempts()->count());
    }

    public function test_deleting_the_pattern_keeps_the_attempt(): void
    {
        $user = User::factory()->create();
        $pattern = Concept::factory()->pattern()->for($user)->create();
        $attempt = Attempt::factory()->for(Problem::factory()->for($user))->create(['pattern_id' => $pattern->id]);

        $this->actingAs($user)->delete(route('concepts.destroy', $pattern));

        $this->assertNull($attempt->refresh()->pattern_id);
    }

    public function test_an_attempt_can_be_edited_and_deleted_by_its_owner(): void
    {
        $user = User::factory()->create();
        $attempt = Attempt::factory()->for(Problem::factory()->for($user))->create(['self_rating' => 1]);
        $stamp = $attempt->attempted_at;

        $this->actingAs($user)->get(route('attempts.edit', $attempt))->assertInertia(fn (Assert $page) => $page->component('attempts/edit'));

        $this->actingAs($user)->put(route('attempts.update', $attempt), $this->payload(['self_rating' => 4]))
            ->assertRedirect(route('problems.show', $attempt->problem_id));
        $this->assertSame(4, $attempt->refresh()->self_rating);
        $this->assertTrue($attempt->attempted_at->equalTo($stamp), 'Sin fecha en la edición se conserva la anterior.');

        $this->actingAs($user)->delete(route('attempts.destroy', $attempt))->assertRedirect(route('problems.show', $attempt->problem_id));
        $this->assertModelMissing($attempt);
    }

    public function test_other_users_cannot_register_edit_or_delete_attempts(): void
    {
        $owner = User::factory()->create();
        $problem = Problem::factory()->for($owner)->create();
        $attempt = Attempt::factory()->for($problem)->create(['self_rating' => 2]);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->post(route('problems.attempts.store', $problem), $this->payload())->assertForbidden();
        $this->actingAs($intruder)->get(route('attempts.edit', $attempt))->assertForbidden();
        $this->actingAs($intruder)->put(route('attempts.update', $attempt), $this->payload(['self_rating' => 4]))->assertForbidden();
        $this->actingAs($intruder)->delete(route('attempts.destroy', $attempt))->assertForbidden();

        $this->assertSame(1, Attempt::count());
        $this->assertSame(2, $attempt->refresh()->self_rating);
    }
}
