<?php

namespace Tests\Feature\Problems;

use App\Enums\Difficulty;
use App\Enums\MetadataStatus;
use App\Enums\Platform;
use App\Integrations\Metadata\ProblemMetadata;
use App\Integrations\Metadata\ProblemMetadataProvider;
use App\Jobs\FetchProblemMetadata;
use App\Models\Problem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\Fakes\FakeProblemMetadataProvider;
use Tests\TestCase;

class RegisterProblemTest extends TestCase
{
    use RefreshDatabase;

    private function store(User $user, string $url, array $extra = [])
    {
        return $this->actingAs($user)->post(route('problems.store'), ['url' => $url, ...$extra]);
    }

    public function test_pasting_a_leetcode_url_creates_the_problem_and_fills_its_metadata(): void
    {
        $fake = FakeProblemMetadataProvider::succeeding(new ProblemMetadata('Two Sum', 'easy', false));
        $this->app->instance(ProblemMetadataProvider::class, $fake);
        $user = User::factory()->create();

        $response = $this->store($user, 'https://leetcode.com/problems/two-sum/');

        $problem = $user->problems()->sole();
        $response->assertRedirect(route('problems.show', $problem));
        $this->assertSame(Platform::LeetCode, $problem->platform);
        $this->assertSame('two-sum', $problem->slug);
        $this->assertSame('https://leetcode.com/problems/two-sum/', $problem->url);
        $this->assertSame('Two Sum', $problem->title);
        $this->assertSame(Difficulty::Easy, $problem->difficulty);
        $this->assertFalse($problem->is_paid_only);
        $this->assertSame(MetadataStatus::Fetched, $problem->metadata_status);
        $this->assertSame(['two-sum'], $fake->calls);
    }

    public function test_the_request_does_not_call_any_external_service_and_starts_pending_with_a_title_from_the_slug(): void
    {
        Queue::fake();
        $fake = FakeProblemMetadataProvider::succeeding();
        $this->app->instance(ProblemMetadataProvider::class, $fake);
        $user = User::factory()->create();

        $this->store($user, 'https://leetcode.com/problems/longest-substring-without-repeating-characters/');

        $problem = $user->problems()->sole();
        $this->assertSame('Longest Substring Without Repeating Characters', $problem->title);
        $this->assertSame(MetadataStatus::Pending, $problem->metadata_status);
        $this->assertNull($problem->difficulty);
        $this->assertSame([], $fake->calls);
        Queue::assertPushed(FetchProblemMetadata::class, 1);
    }

    public function test_url_variants_of_the_same_problem_do_not_create_duplicates(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $this->store($user, 'https://leetcode.com/problems/two-sum/description/');
        $first = $user->problems()->sole();

        $response = $this->store($user, 'https://www.leetcode.com/problems/two-sum/solutions/?envType=study-plan#top');
        $this->store($user, 'HTTPS://LeetCode.com/problems/Two-Sum');

        $this->assertSame(1, $user->problems()->count());
        $response->assertRedirect(route('problems.show', $first));
        Queue::assertPushed(FetchProblemMetadata::class, 1);
    }

    public function test_two_users_can_register_the_same_problem(): void
    {
        Queue::fake();
        $this->store(User::factory()->create(), 'https://leetcode.com/problems/two-sum/');
        $this->store(User::factory()->create(), 'https://leetcode.com/problems/two-sum/');

        $this->assertSame(2, Problem::count());
    }

    public function test_failed_metadata_leaves_the_problem_created_and_editable(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $this->store($user, 'https://leetcode.com/problems/two-sum/');
        $problem = $user->problems()->sole();

        $job = new FetchProblemMetadata($problem->id);

        try {
            $job->handle(FakeProblemMetadataProvider::failing());
            $this->fail('El proveedor debía fallar.');
        } catch (\Throwable $e) {
            $job->failed($e);
        }

        $this->assertSame(MetadataStatus::Failed, $problem->refresh()->metadata_status);

        $this->actingAs($user)->put(route('problems.update', $problem), [
            'title' => 'Two Sum (manual)',
            'difficulty' => 'easy',
            'is_paid_only' => true,
        ])->assertRedirect(route('problems.show', $problem));

        $problem->refresh();
        $this->assertSame('Two Sum (manual)', $problem->title);
        $this->assertSame(Difficulty::Easy, $problem->difficulty);
        $this->assertTrue($problem->is_paid_only);
    }

    public function test_with_the_integration_disabled_no_request_leaves_the_server(): void
    {
        config(['deliberia.leetcode.metadata_enabled' => false]);
        $user = User::factory()->create();

        // Http::preventStrayRequests() (TestCase) haría fallar cualquier llamada de red.
        try {
            $this->store($user, 'https://leetcode.com/problems/two-sum/');
        } catch (\Throwable) {
            // En la cola sync el proveedor desactivado lanza al agotar el intento.
        }

        $problem = $user->problems()->sole();
        $this->assertContains($problem->metadata_status, [MetadataStatus::Pending, MetadataStatus::Failed]);
        $this->assertSame('Two Sum', $problem->title);
    }

    public function test_the_job_keeps_what_the_user_edited(): void
    {
        $problem = Problem::factory()->create([
            'slug' => 'two-sum',
            'title' => 'Mi título',
            'difficulty' => Difficulty::Hard,
            'is_paid_only' => true,
            'metadata_status' => MetadataStatus::Pending,
        ]);

        (new FetchProblemMetadata($problem->id))->handle(FakeProblemMetadataProvider::succeeding(new ProblemMetadata('Two Sum', 'easy', false)));

        $problem->refresh();
        $this->assertSame('Mi título', $problem->title);
        $this->assertSame(Difficulty::Hard, $problem->difficulty);
        $this->assertTrue($problem->is_paid_only);
        $this->assertSame(MetadataStatus::Fetched, $problem->metadata_status);
    }

    public function test_the_job_marks_paid_problems(): void
    {
        $problem = Problem::factory()->create(['slug' => 'two-sum', 'title' => 'Two Sum', 'difficulty' => null, 'metadata_status' => MetadataStatus::Pending]);

        (new FetchProblemMetadata($problem->id))->handle(FakeProblemMetadataProvider::succeeding(new ProblemMetadata('Two Sum', 'medium', true)));

        $problem->refresh();
        $this->assertSame(Difficulty::Medium, $problem->difficulty);
        $this->assertTrue($problem->is_paid_only);
    }

    public function test_a_leetcode_url_that_is_not_a_problem_is_rejected(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $this->store($user, 'https://leetcode.com/contest/')->assertSessionHasErrors('url');
        $this->store($user, 'https://example.com/problems/two-sum/')->assertSessionHasErrors('url');
        $this->store($user, 'https://leetcode.com.evil.example.com/problems/two-sum/')->assertSessionHasErrors('url');

        $this->assertSame(0, $user->problems()->count());
    }

    public function test_only_minimal_fields_are_stored(): void
    {
        $columns = Schema::getColumnListing('problems');

        $this->assertEqualsCanonicalizing(
            ['id', 'user_id', 'platform', 'slug', 'url', 'title', 'difficulty', 'is_paid_only', 'metadata_status', 'created_at', 'updated_at'],
            $columns,
        );
    }
}
