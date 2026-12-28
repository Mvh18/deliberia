<?php

namespace Tests\Feature\Notes;

use App\Models\Concept;
use App\Models\Note;
use App\Models\Problem;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NoteTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_a_note_on_a_problem_appears_in_its_detail(): void
    {
        $problem = Problem::factory()->for($this->user)->create();

        $this->actingAs($this->user)->post(route('problems.notes.store', $problem), ['body' => 'Usar un hashmap'])
            ->assertRedirect(route('problems.show', $problem));

        $this->actingAs($this->user)->get(route('problems.show', $problem))->assertInertia(fn (Assert $page) => $page
            ->has('notes', 1)->where('notes.0.body', 'Usar un hashmap')->where('notes.0.timestamp_seconds', null));
    }

    public function test_a_note_on_an_article_is_stored_and_shown(): void
    {
        $article = Resource::factory()->for($this->user)->create();

        $this->actingAs($this->user)->post(route('resources.notes.store', $article), ['body' => 'Resumen'])
            ->assertRedirect(route('resources.show', $article));

        $this->actingAs($this->user)->get(route('resources.show', $article))->assertInertia(fn (Assert $page) => $page
            ->has('notes', 1)->where('notes.0.body', 'Resumen'));
    }

    public function test_video_notes_can_carry_a_timestamp_and_are_ordered_by_second(): void
    {
        $video = Resource::factory()->video()->for($this->user)->create();

        foreach ([['Final', 754], ['Sin marca', null], ['Inicio', 5]] as [$body, $seconds]) {
            $this->actingAs($this->user)->post(route('resources.notes.store', $video), ['body' => $body, 'timestamp_seconds' => $seconds])
                ->assertRedirect();
        }

        $this->actingAs($this->user)->get(route('resources.show', $video))->assertInertia(fn (Assert $page) => $page
            ->where('notes.0.body', 'Inicio')->where('notes.0.timestamp_seconds', 5)
            ->where('notes.1.timestamp_seconds', 754)
            ->where('notes.2.body', 'Sin marca'));
    }

    public function test_a_timestamp_is_rejected_outside_a_video(): void
    {
        $article = Resource::factory()->for($this->user)->create();
        $problem = Problem::factory()->for($this->user)->create();

        $this->actingAs($this->user)->post(route('resources.notes.store', $article), ['body' => 'x', 'timestamp_seconds' => 30])
            ->assertSessionHasErrors('timestamp_seconds');
        $this->actingAs($this->user)->post(route('problems.notes.store', $problem), ['body' => 'x', 'timestamp_seconds' => 30])
            ->assertSessionHasErrors('timestamp_seconds');

        $this->assertSame(0, Note::count());
    }

    public function test_an_empty_timestamp_is_allowed_outside_a_video(): void
    {
        $problem = Problem::factory()->for($this->user)->create();

        $this->actingAs($this->user)->post(route('problems.notes.store', $problem), ['body' => 'x', 'timestamp_seconds' => ''])
            ->assertSessionHasNoErrors();

        $this->assertNull($problem->notes()->sole()->timestamp_seconds);
    }

    public function test_negative_or_non_integer_timestamps_are_rejected(): void
    {
        $video = Resource::factory()->video()->for($this->user)->create();

        foreach ([-1, 'abc', 1.5] as $value) {
            $this->actingAs($this->user)->post(route('resources.notes.store', $video), ['body' => 'x', 'timestamp_seconds' => $value])
                ->assertSessionHasErrors('timestamp_seconds');
        }

        $this->assertSame(0, Note::count());
    }

    public function test_the_database_rejects_a_negative_timestamp(): void
    {
        $video = Resource::factory()->video()->for($this->user)->create();

        $this->expectException(QueryException::class);

        DB::table('notes')->insert([
            'notable_type' => 'resource', 'notable_id' => $video->id, 'body' => 'x', 'timestamp_seconds' => -1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_the_body_is_required(): void
    {
        $problem = Problem::factory()->for($this->user)->create();

        $this->actingAs($this->user)->post(route('problems.notes.store', $problem), ['body' => ''])->assertSessionHasErrors('body');
    }

    public function test_a_note_can_be_edited_and_deleted(): void
    {
        $video = Resource::factory()->video()->for($this->user)->create();
        $note = $video->notes()->create(['body' => 'Antes', 'timestamp_seconds' => 10]);

        $this->actingAs($this->user)->put(route('notes.update', $note), ['body' => 'Después', 'timestamp_seconds' => 20])
            ->assertRedirect(route('resources.show', $video));
        $note->refresh();
        $this->assertSame('Después', $note->body);
        $this->assertSame(20, $note->timestamp_seconds);

        $this->actingAs($this->user)->delete(route('notes.destroy', $note))->assertRedirect(route('resources.show', $video));
        $this->assertModelMissing($note);
        $this->assertModelExists($video);
    }

    public function test_editing_a_problem_note_redirects_to_the_problem_and_rejects_timestamps(): void
    {
        $problem = Problem::factory()->for($this->user)->create();
        $note = $problem->notes()->create(['body' => 'Antes']);

        $this->actingAs($this->user)->put(route('notes.update', $note), ['body' => 'Después'])->assertRedirect(route('problems.show', $problem));
        $this->actingAs($this->user)->put(route('notes.update', $note), ['body' => 'x', 'timestamp_seconds' => 5])->assertSessionHasErrors('timestamp_seconds');

        $this->assertSame('Después', $note->refresh()->body);
    }

    public function test_concept_notes_are_shown_newest_first_and_return_to_the_concept(): void
    {
        $concept = Concept::factory()->for($this->user)->create();
        $this->actingAs($this->user);

        foreach (['Primera', 'Segunda'] as $body) {
            $this->post(route('concepts.notes.store', $concept), ['body' => $body])->assertRedirect(route('concepts.show', $concept));
        }

        $this->get(route('concepts.show', $concept))->assertInertia(fn (Assert $page) => $page
            ->has('notes', 2)->where('notes.0.body', 'Segunda')->where('notes.1.body', 'Primera'));

        $note = $concept->notes()->where('body', 'Primera')->sole();

        $this->put(route('notes.update', $note), ['body' => 'Editada'])->assertRedirect(route('concepts.show', $concept));
        $this->assertSame('Editada', $note->refresh()->body);

        $this->delete(route('notes.destroy', $note))->assertRedirect(route('concepts.show', $concept));
        $this->assertModelMissing($note);
        $this->assertModelExists($concept);
    }

    public function test_a_timestamp_is_rejected_on_a_concept_note(): void
    {
        $concept = Concept::factory()->for($this->user)->create();
        $note = $concept->notes()->create(['body' => 'Antes']);
        $error = ['timestamp_seconds' => 'Solo las notas de un video admiten marca de tiempo.'];

        $this->actingAs($this->user)->post(route('concepts.notes.store', $concept), ['body' => 'x', 'timestamp_seconds' => 30])->assertSessionHasErrors($error);
        $this->actingAs($this->user)->put(route('notes.update', $note), ['body' => 'x', 'timestamp_seconds' => 30])->assertSessionHasErrors($error);

        $this->assertSame(['Antes'], Note::pluck('body')->all());
    }

    public function test_other_users_cannot_create_edit_or_delete_concept_notes(): void
    {
        $concept = Concept::factory()->create();
        $note = $concept->notes()->create(['body' => 'Privada']);

        $this->actingAs($this->user)->post(route('concepts.notes.store', $concept), ['body' => 'x'])->assertForbidden();
        $this->actingAs($this->user)->put(route('notes.update', $note), ['body' => 'Hackeada'])->assertForbidden();
        $this->actingAs($this->user)->delete(route('notes.destroy', $note))->assertForbidden();

        $this->assertSame(['Privada'], Note::pluck('body')->all());
    }

    public function test_other_users_cannot_create_edit_or_delete_notes(): void
    {
        $owner = User::factory()->create();
        $video = Resource::factory()->video()->for($owner)->create();
        $problem = Problem::factory()->for($owner)->create();
        $note = $video->notes()->create(['body' => 'Mía']);

        $this->actingAs($this->user)->post(route('resources.notes.store', $video), ['body' => 'x'])->assertForbidden();
        $this->actingAs($this->user)->post(route('problems.notes.store', $problem), ['body' => 'x'])->assertForbidden();
        $this->actingAs($this->user)->put(route('notes.update', $note), ['body' => 'Hackeada'])->assertForbidden();
        $this->actingAs($this->user)->delete(route('notes.destroy', $note))->assertForbidden();

        $this->assertSame(1, Note::count());
        $this->assertSame('Mía', $note->refresh()->body);
    }

    public function test_notes_of_other_users_are_never_shown(): void
    {
        $owner = User::factory()->create();
        $video = Resource::factory()->video()->for($owner)->create();
        $video->notes()->create(['body' => 'Privada']);

        $this->actingAs($this->user)->get(route('resources.show', $video))->assertForbidden();
    }

    public function test_deleting_a_resource_or_problem_deletes_its_notes_and_only_its_notes(): void
    {
        $resource = Resource::factory()->for($this->user)->create();
        $problem = Problem::factory()->for($this->user)->create();
        $keep = Resource::factory()->for($this->user)->create();
        $resource->notes()->create(['body' => 'a']);
        $problem->notes()->create(['body' => 'b']);
        $keep->notes()->create(['body' => 'c']);

        $this->actingAs($this->user)->delete(route('resources.destroy', $resource));
        $this->actingAs($this->user)->delete(route('problems.destroy', $problem));

        $this->assertSame(['c'], Note::pluck('body')->all());
    }
}
