<?php

namespace Tests\Feature;

use App\Enums\AttemptResult;
use App\Enums\Difficulty;
use App\Models\Attempt;
use App\Models\Problem;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_the_summary_shows_progress_solved_by_difficulty_and_recent_attempts(): void
    {
        $user = User::factory()->create();
        Resource::factory()->inProgress()->for($user)->count(2)->create();
        Resource::factory()->for($user)->create();
        Resource::factory()->completed()->for($user)->create();

        $easy = Problem::factory()->for($user)->count(3)->create(['difficulty' => Difficulty::Easy]);
        $medium = Problem::factory()->for($user)->create(['difficulty' => Difficulty::Medium]);
        $unsolved = Problem::factory()->for($user)->create(['difficulty' => Difficulty::Hard]);

        // Varios intentos resueltos del mismo problema cuentan una sola vez.
        foreach ($easy as $problem) {
            Attempt::factory()->for($problem)->create(['result' => AttemptResult::Solved]);
        }
        Attempt::factory()->for($easy[0])->create(['result' => AttemptResult::Solved]);
        Attempt::factory()->for($medium)->create(['result' => AttemptResult::Solved]);
        Attempt::factory()->for($unsolved)->create(['result' => AttemptResult::Failed]);

        $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('in_progress', 2)
            ->where('solved.total', 4)
            ->where('solved.by_difficulty.easy', 3)
            ->where('solved.by_difficulty.medium', 1)
            ->where('solved.by_difficulty.hard', 0)
            ->has('recent_attempts', 6)
            ->where('counts.resources', 4)
            ->where('counts.problems', 5));
    }

    public function test_recent_attempts_are_newest_first_with_their_problem_and_capped(): void
    {
        $user = User::factory()->create();
        $problem = Problem::factory()->for($user)->create(['title' => 'Two Sum']);
        $old = Attempt::factory()->for($problem)->create(['attempted_at' => now()->subDays(9)]);
        $new = Attempt::factory()->for($problem)->create(['attempted_at' => now()->subDay()]);
        Attempt::factory()->for($problem)->count(12)->create(['attempted_at' => now()->subDays(5)]);

        $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->has('recent_attempts', 10)
            ->where('recent_attempts.0.id', $new->id)
            ->where('recent_attempts.0.problem.title', 'Two Sum')
            ->where('recent_attempts', fn ($attempts) => ! $attempts->pluck('id')->contains($old->id)));
    }

    public function test_an_empty_dashboard_renders_with_zeros(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->has('in_progress', 0)
            ->has('recent_attempts', 0)
            ->where('solved.total', 0)
            ->where('solved.by_difficulty.easy', 0)
            ->where('solved.by_difficulty.medium', 0)
            ->where('solved.by_difficulty.hard', 0)
            ->where('counts.resources', 0)
            ->where('counts.problems', 0));
    }

    public function test_data_from_other_users_is_neither_shown_nor_counted(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Resource::factory()->inProgress()->for($other)->count(3)->create();
        $foreign = Problem::factory()->for($other)->create(['difficulty' => Difficulty::Easy]);
        Attempt::factory()->for($foreign)->count(4)->create(['result' => AttemptResult::Solved]);

        $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->has('in_progress', 0)
            ->has('recent_attempts', 0)
            ->where('solved.total', 0)
            ->where('solved.by_difficulty.easy', 0)
            ->where('counts.resources', 0)
            ->where('counts.problems', 0));
    }

    public function test_the_number_of_queries_does_not_grow_with_the_data(): void
    {
        $user = User::factory()->create();
        $count = function () use ($user): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($user)->get(route('dashboard'))->assertOk();

            return count(DB::getQueryLog());
        };

        // Con una fila de cada tipo, para que se ejecuten todas las consultas (Eloquent omite
        // la carga ansiosa cuando no hay intentos).
        Attempt::factory()->for(Problem::factory()->for($user))->create();
        Resource::factory()->inProgress()->for($user)->create();

        $before = $count();

        $problems = Problem::factory()->for($user)->count(8)->create();
        foreach ($problems as $problem) {
            Attempt::factory()->for($problem)->count(2)->create();
        }
        Resource::factory()->inProgress()->for($user)->count(8)->create();

        $this->assertSame($before, $count());
    }
}
