<?php

namespace Tests\Feature\Console;

use App\Integrations\Metadata\ProblemMetadata;
use App\Integrations\Metadata\ProblemMetadataProvider;
use App\Integrations\Metadata\VideoMetadata;
use App\Integrations\Metadata\VideoMetadataProvider;
use App\Jobs\FetchProblemMetadata;
use App\Jobs\FetchVideoMetadata;
use App\Models\Concept;
use App\Models\LearningPath;
use App\Models\Problem;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeProblemMetadataProvider;
use Tests\Fakes\FakeVideoMetadataProvider;
use Tests\TestCase;

class ImportPathCommandTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['email' => 'ada@example.com']);
        $this->app->instance(VideoMetadataProvider::class, FakeVideoMetadataProvider::succeeding(new VideoMetadata('Video', 'Canal', 600, 'https://i.ytimg.com/a.jpg')));
        $this->app->instance(ProblemMetadataProvider::class, FakeProblemMetadataProvider::succeeding(new ProblemMetadata('Problema', 'easy', false)));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function file(array $data): string
    {
        $file = tempnam(sys_get_temp_dir(), 'path').'.json';
        file_put_contents($file, json_encode($data));
        $this->beforeApplicationDestroyed(fn () => @unlink($file));

        return $file;
    }

    /**
     * @return array<string, mixed>
     */
    private function sample(): array
    {
        return [
            'name' => 'NeetCode (prueba)',
            'description' => 'Ruta de prueba',
            'groups' => [
                ['concept' => 'Two Pointers', 'kind' => 'pattern', 'items' => [
                    ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
                    ['url' => 'https://leetcode.com/problems/valid-palindrome/'],
                ]],
                ['concept' => 'Sliding Window', 'kind' => 'pattern', 'items' => [
                    ['url' => 'https://leetcode.com/problems/best-time-to-buy-and-sell-stock/description/'],
                ]],
            ],
        ];
    }

    private function import(array $data)
    {
        return $this->artisan('deliberia:path:import', ['file' => $this->file($data), '--user' => 'ada@example.com']);
    }

    public function test_it_imports_a_path_with_concepts_videos_and_problems_in_file_order(): void
    {
        $this->import($this->sample())->assertExitCode(0);

        $path = $this->user->learningPaths()->sole();
        $this->assertSame('NeetCode (prueba)', $path->name);
        $this->assertSame(
            ['resource', 'problem', 'problem'],
            $path->items()->pluck('item_type')->all(),
        );
        $this->assertSame(1, $this->user->resources()->count());
        $this->assertSame(2, $this->user->problems()->count());
        $this->assertSame(['Sliding Window', 'Two Pointers'], $this->user->concepts()->orderBy('name')->pluck('name')->all());
        $this->assertTrue($this->user->concepts()->where('name', 'Two Pointers')->sole()->kind->value === 'pattern');

        $two = Concept::where('name', 'Two Pointers')->sole();
        $this->assertSame(1, $two->resources()->count());
        $this->assertSame(1, $two->problems()->count());
        $this->assertSame('Problema', $this->user->problems()->where('slug', 'valid-palindrome')->sole()->title);
    }

    public function test_running_it_twice_duplicates_nothing(): void
    {
        $this->import($this->sample())->assertExitCode(0);
        $this->import($this->sample())->assertExitCode(0);

        $this->assertSame(1, LearningPath::count());
        $this->assertSame(1, Resource::count());
        $this->assertSame(2, Problem::count());
        $this->assertSame(2, Concept::count());
        $this->assertSame(3, $this->user->learningPaths()->sole()->items()->count());
        $this->assertSame(3, DB::table('conceptables')->count());
    }

    public function test_the_summary_reports_created_then_reused(): void
    {
        $this->import($this->sample())->expectsOutputToContain('Importación completada.')->assertExitCode(0);
        $this->import($this->sample())->expectsOutputToContain('Importación completada.')->assertExitCode(0);
    }

    public function test_it_reuses_existing_problems_resources_and_concepts_including_url_variants(): void
    {
        $existing = Concept::factory()->for($this->user)->create(['name' => 'two pointers']);
        Problem::factory()->for($this->user)->create(['slug' => 'valid-palindrome']);

        $this->import($this->sample())->assertExitCode(0);

        $this->assertSame(1, $this->user->problems()->where('slug', 'valid-palindrome')->count());
        $this->assertSame(2, $this->user->concepts()->count(), 'El concepto existente se reutiliza sin distinguir mayúsculas.');
        $this->assertSame(2, $existing->problems()->count() + $existing->resources()->count());
    }

    public function test_a_rejected_url_is_reported_and_the_rest_continues(): void
    {
        $data = $this->sample();
        $data['groups'][0]['items'] = [
            ['url' => 'https://example.com/problems/two-sum/'],
            ['url' => 'https://leetcode.com/contest/'],
            ['url' => 'https://www.youtube.com/channel/abc'],
            ['url' => 'https://leetcode.com/problems/valid-palindrome/'],
        ];

        $this->import($data)
            ->expectsOutputToContain('Dominio no soportado')
            ->expectsOutputToContain('no es un problema de LeetCode')
            ->expectsOutputToContain('no es un video de YouTube')
            ->expectsOutputToContain('3 URL(s) rechazada(s)')
            ->assertExitCode(0);

        $this->assertSame(2, $this->user->problems()->count());
        $this->assertSame(2, $this->user->learningPaths()->sole()->items()->count());
    }

    public function test_rejected_urls_never_trigger_a_network_call(): void
    {
        $data = ['name' => 'x', 'groups' => [['concept' => 'C', 'items' => [['url' => 'https://evil.example.com/problems/two-sum/']]]]];

        // Http::preventStrayRequests() (TestCase) haría fallar cualquier llamada de red.
        $this->import($data)->assertExitCode(0);

        $this->assertSame(0, Problem::count());
        $this->assertSame(0, Resource::count());
    }

    public function test_it_dispatches_the_metadata_jobs(): void
    {
        Queue::fake();

        $this->import($this->sample())->assertExitCode(0);

        Queue::assertPushed(FetchVideoMetadata::class, 1);
        Queue::assertPushed(FetchProblemMetadata::class, 2);
    }

    public function test_it_fails_for_an_unknown_user_a_missing_file_or_invalid_json(): void
    {
        $this->artisan('deliberia:path:import', ['file' => $this->file($this->sample()), '--user' => 'nadie@example.com'])
            ->expectsOutputToContain('No existe ningún usuario')->assertExitCode(1);

        $this->artisan('deliberia:path:import', ['file' => '/no/existe.json', '--user' => 'ada@example.com'])
            ->expectsOutputToContain('No se puede leer')->assertExitCode(1);

        $bad = tempnam(sys_get_temp_dir(), 'bad');
        file_put_contents($bad, '{not json');
        $this->artisan('deliberia:path:import', ['file' => $bad, '--user' => 'ada@example.com'])
            ->expectsOutputToContain('no es un JSON válido')->assertExitCode(1);
        unlink($bad);

        $this->artisan('deliberia:path:import', ['file' => $this->file($this->sample())])
            ->expectsOutputToContain('--user')->assertExitCode(1);
    }

    public function test_an_invalid_structure_imports_nothing(): void
    {
        $this->import(['name' => '', 'groups' => [['concept' => 'C', 'kind' => 'otro', 'items' => [['x' => 1]]]]])
            ->expectsOutputToContain('La estructura del archivo no es válida')
            ->assertExitCode(1);

        $this->assertSame(0, LearningPath::count());
        $this->assertSame(0, Concept::count());
    }

    public function test_only_the_given_user_receives_the_data(): void
    {
        $other = User::factory()->create();

        $this->import($this->sample())->assertExitCode(0);

        $this->assertSame(0, $other->learningPaths()->count() + $other->problems()->count() + $other->resources()->count() + $other->concepts()->count());
    }

    public function test_the_bundled_example_file_is_valid_and_importable(): void
    {
        $this->artisan('deliberia:path:import', ['file' => base_path('docs/examples/path-import.example.json'), '--user' => 'ada@example.com'])
            ->expectsOutputToContain('Importación completada.')
            ->assertExitCode(0);

        $this->assertSame(1, $this->user->learningPaths()->count());
        $this->assertGreaterThanOrEqual(3, $this->user->problems()->count());
    }
}
