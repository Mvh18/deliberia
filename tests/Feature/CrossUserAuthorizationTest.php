<?php

namespace Tests\Feature;

use App\Actions\Paths\AddPathItem;
use App\Models\Attempt;
use App\Models\Concept;
use App\Models\LearningPath;
use App\Models\Problem;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Criterio de aceptación 7 de la Fase 1: un usuario no puede ver ni modificar datos de otro.
 *
 * Con dos usuarios recorre todas las rutas de la fase que reciben un elemento y comprueba
 * que el intruso recibe 403 o 404 y que nada cambia en la base de datos. Si se añade una
 * ruta nueva con parámetros, el test de cobertura obliga a añadirla aquí.
 */
class CrossUserAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $intruder;

    /** @var array<string, mixed> */
    private array $fixtures;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->intruder = User::factory()->create();

        $resource = Resource::factory()->video()->for($this->owner)->create();
        $problem = Problem::factory()->for($this->owner)->create();
        $concept = Concept::factory()->for($this->owner)->create();
        $prerequisite = Concept::factory()->for($this->owner)->create();
        $concept->prerequisites()->attach($prerequisite);
        $path = LearningPath::factory()->for($this->owner)->create();
        $pathItem = app(AddPathItem::class)->handle($path, $resource);

        $this->fixtures = [
            'resource' => $resource,
            'problem' => $problem,
            'attempt' => Attempt::factory()->for($problem)->create(),
            'concept' => $concept,
            'prerequisite' => $prerequisite,
            'path' => $path,
            'pathItem' => $pathItem,
            'conceptPathItem' => app(AddPathItem::class)->handle($path, $concept),
            'note' => $resource->notes()->create(['body' => 'Privada', 'timestamp_seconds' => 5]),
            'conceptNote' => $concept->notes()->create(['body' => 'Privada']),
        ];
    }

    /**
     * Cada ruta con parámetros de la fase (con «#variante» si se repite con otro elemento): nombre => [método, parámetros de ruta, cuerpo válido].
     *
     * @return array<string, array{0: string, 1: list<string>, 2: array<string, mixed>}>
     */
    private function cases(): array
    {
        $note = ['body' => 'Hackeada'];

        return [
            'resources.show' => ['get', ['resource'], []],
            'resources.edit' => ['get', ['resource'], []],
            'resources.update' => ['put', ['resource'], ['title' => 'Hackeado', 'status' => 'completed', 'thumbnail_url' => null]],
            'resources.destroy' => ['delete', ['resource'], []],
            'resources.notes.store' => ['post', ['resource'], $note],
            'problems.show' => ['get', ['problem'], []],
            'problems.edit' => ['get', ['problem'], []],
            'problems.update' => ['put', ['problem'], ['title' => 'Hackeado', 'is_paid_only' => true]],
            'problems.destroy' => ['delete', ['problem'], []],
            'problems.notes.store' => ['post', ['problem'], $note],
            'problems.attempts.store' => ['post', ['problem'], ['result' => 'solved', 'duration_minutes' => 1, 'self_rating' => 3, 'used_hint' => false, 'language' => 'Python']],
            'attempts.edit' => ['get', ['attempt'], []],
            'attempts.update' => ['put', ['attempt'], ['result' => 'failed', 'duration_minutes' => 1, 'self_rating' => 1, 'used_hint' => true, 'language' => 'C']],
            'attempts.destroy' => ['delete', ['attempt'], []],
            'concepts.show' => ['get', ['concept'], []],
            'concepts.edit' => ['get', ['concept'], []],
            'concepts.update' => ['put', ['concept'], ['kind' => 'concept', 'name' => 'Hackeado']],
            'concepts.destroy' => ['delete', ['concept'], []],
            'concepts.notes.store' => ['post', ['concept'], $note],
            'concepts.prerequisites.store' => ['post', ['concept'], ['prerequisite_id' => '{prerequisite}']],
            'concepts.prerequisites.destroy' => ['delete', ['concept', 'prerequisite'], []],
            'learning-paths.show' => ['get', ['path'], []],
            'learning-paths.edit' => ['get', ['path'], []],
            'learning-paths.update' => ['put', ['path'], ['name' => 'Hackeada']],
            'learning-paths.destroy' => ['delete', ['path'], []],
            'learning-paths.items.store' => ['post', ['path'], ['item_type' => 'resource', 'item_id' => '{resource}']],
            'learning-paths.items.reorder' => ['put', ['path'], ['ids' => ['{conceptPathItem}', '{pathItem}']]],
            'learning-paths.items.destroy' => ['delete', ['path', 'pathItem'], []],
            'learning-paths.items.destroy#concept' => ['delete', ['path', 'conceptPathItem'], []],
            'notes.update' => ['put', ['note'], $note],
            'notes.destroy' => ['delete', ['note'], []],
            'notes.update#concept' => ['put', ['conceptNote'], $note],
            'notes.destroy#concept' => ['delete', ['conceptNote'], []],
        ];
    }

    /**
     * Rutas de listado y alta de nivel superior: no reciben un elemento ajeno, pero no deben exponer datos ajenos.
     *
     * @return list<string>
     */
    private function collectionRoutes(): array
    {
        return [
            'resources.index', 'resources.create', 'resources.store',
            'problems.index', 'problems.create', 'problems.store',
            'concepts.index', 'concepts.create', 'concepts.store',
            'learning-paths.index', 'learning-paths.create', 'learning-paths.store',
        ];
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function snapshot(): array
    {
        $tables = ['resources', 'problems', 'attempts', 'concepts', 'concept_prerequisites', 'conceptables', 'learning_paths', 'learning_path_items', 'notes'];

        return collect($tables)->mapWithKeys(fn (string $table): array => [
            $table => DB::table($table)->orderBy(DB::raw('1'))->get()->map(fn ($row) => (array) $row)->all(),
        ])->all();
    }

    private function resolve(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/^\{(\w+)\}$/', $value, $m) === 1) {
            return $this->fixtures[$m[1]]->getKey();
        }

        return is_array($value) ? array_map($this->resolve(...), $value) : $value;
    }

    public function test_the_intruder_gets_403_or_404_on_every_route_and_nothing_changes(): void
    {
        $before = $this->snapshot();

        foreach ($this->cases() as $name => [$method, $params, $body]) {
            $url = route(Str::before($name, '#'), array_map(fn (string $key) => $this->fixtures[$key], $params));

            $response = $this->actingAs($this->intruder)->{$method}($url, (array) $this->resolve($body));

            $this->assertContains($response->getStatusCode(), [403, 404], "{$name} devolvió {$response->getStatusCode()} a un usuario ajeno.");
        }

        $this->assertSame($before, $this->snapshot(), 'Un usuario ajeno modificó datos.');
    }

    public function test_the_owner_is_not_locked_out_of_the_same_routes(): void
    {
        // Control: los mismos GET funcionan para el dueño, así que el 403 anterior no es un fallo de la ruta.
        foreach ($this->cases() as $name => [$method, $params]) {
            if ($method !== 'get') {
                continue;
            }

            $url = route(Str::before($name, '#'), array_map(fn (string $key) => $this->fixtures[$key], $params));

            $this->actingAs($this->owner)->get($url)->assertOk();
        }
    }

    public function test_listings_and_the_dashboard_never_expose_other_users_data(): void
    {
        foreach (['resources.index', 'problems.index', 'concepts.index', 'learning-paths.index'] as $name) {
            $this->actingAs($this->intruder)->get(route($name))->assertOk()->assertInertia(
                fn (Assert $page) => $page->where(
                    explode('.', $name)[0] === 'learning-paths' ? 'paths' : (explode('.', $name)[0] === 'concepts' ? 'concepts' : explode('.', $name)[0].'.data'),
                    fn ($items) => count($items) === 0,
                ),
            );
        }

        $this->actingAs($this->intruder)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->has('in_progress', 0)->has('recent_attempts', 0)->where('solved.total', 0)->where('counts.resources', 0)->where('counts.problems', 0));
    }

    public function test_creation_forms_only_offer_the_users_own_concepts_and_candidates(): void
    {
        $this->actingAs($this->intruder)->get(route('resources.create'))->assertInertia(fn (Assert $page) => $page->has('concepts', 0));
        $this->actingAs($this->intruder)->get(route('problems.create'))->assertInertia(fn (Assert $page) => $page->has('concepts', 0));

        $ownPath = LearningPath::factory()->for($this->intruder)->create();
        $this->actingAs($this->intruder)->get(route('learning-paths.show', $ownPath))->assertInertia(fn (Assert $page) => $page
            ->has('candidates.resources', 0)->has('candidates.problems', 0)->has('candidates.concepts', 0));
    }

    public function test_the_intruder_cannot_link_the_owners_items_into_their_own_data(): void
    {
        $ownPath = LearningPath::factory()->for($this->intruder)->create();
        $ownConcept = Concept::factory()->for($this->intruder)->create();

        // A una ruta propia
        $this->actingAs($this->intruder)->post(route('learning-paths.items.store', $ownPath), ['item_type' => 'resource', 'item_id' => $this->fixtures['resource']->id])->assertSessionHasErrors('item_id');
        $this->actingAs($this->intruder)->post(route('learning-paths.items.store', $ownPath), ['item_type' => 'problem', 'item_id' => $this->fixtures['problem']->id])->assertSessionHasErrors('item_id');
        $this->actingAs($this->intruder)->post(route('learning-paths.items.store', $ownPath), ['item_type' => 'concept', 'item_id' => $this->fixtures['concept']->id])->assertSessionHasErrors('item_id');
        // Como prerrequisito propio
        $this->actingAs($this->intruder)->post(route('concepts.prerequisites.store', $ownConcept), ['prerequisite_id' => $this->fixtures['concept']->id])->assertSessionHasErrors('prerequisite_id');
        // Como concepto de un recurso o problema propio
        $this->actingAs($this->intruder)->post(route('resources.store'), ['type' => 'article', 'url' => 'https://example.com/a', 'title' => 'A', 'concept_ids' => [$this->fixtures['concept']->id]])->assertSessionHasErrors('concept_ids.0');
        // Como patrón de un intento propio
        $ownProblem = Problem::factory()->for($this->intruder)->create();
        $this->actingAs($this->intruder)->post(route('problems.attempts.store', $ownProblem), [
            'result' => 'solved', 'duration_minutes' => 1, 'self_rating' => 3, 'used_hint' => false, 'language' => 'Python',
            'pattern_id' => $this->fixtures['concept']->id,
        ])->assertSessionHasErrors('pattern_id');

        $this->assertSame(0, $ownPath->items()->count());
        $this->assertSame(0, $ownConcept->prerequisites()->count());
    }

    public function test_every_phase_route_with_a_parameter_is_covered_by_this_test(): void
    {
        $prefixes = ['resources.', 'problems.', 'attempts.', 'concepts.', 'learning-paths.', 'notes.'];

        $parameterised = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => $route->getName() !== null
                && collect($prefixes)->contains(fn (string $p) => str_starts_with((string) $route->getName(), $p))
                && str_contains($route->uri(), '{'))
            ->map(fn ($route) => $route->getName())
            ->values()
            ->all();

        $covered = collect($this->cases())->keys()->map(fn (string $name) => Str::before($name, '#'))->unique()->values()->all();

        $this->assertEqualsCanonicalizing($parameterised, $covered, 'Hay rutas con parámetros sin cubrir (o casos sobrantes) en CrossUserAuthorizationTest.');

        // Y las que no reciben un elemento están listadas explícitamente.
        $collections = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => $route->getName() !== null
                && collect($prefixes)->contains(fn (string $p) => str_starts_with((string) $route->getName(), $p))
                && ! str_contains($route->uri(), '{'))
            ->map(fn ($route) => $route->getName())
            ->values()
            ->all();

        $this->assertEqualsCanonicalizing($collections, $this->collectionRoutes());
    }

    public function test_guests_are_redirected_to_login_on_every_phase_route(): void
    {
        foreach ($this->cases() as $name => [$method, $params]) {
            $url = route(Str::before($name, '#'), array_map(fn (string $key) => $this->fixtures[$key], $params));

            $this->{$method}($url)->assertRedirect(route('login'));
        }

        foreach ($this->collectionRoutes() as $name) {
            $method = str_ends_with($name, '.store') ? 'post' : 'get';

            $this->{$method}(route($name))->assertRedirect(route('login'));
        }
    }
}
