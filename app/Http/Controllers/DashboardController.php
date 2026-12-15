<?php

namespace App\Http\Controllers;

use App\Enums\Difficulty;
use App\Models\Attempt;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        // Todas las consultas parten de las relaciones del usuario: nunca ven datos ajenos.
        $solved = $user->problems()->whereHas('attempts', fn ($query) => $query->where('result', 'solved'));

        /** @var array<string, int> $byDifficulty */
        $byDifficulty = (clone $solved)->reorder()
            ->selectRaw('difficulty, count(*) as total')
            ->groupBy('difficulty')
            ->pluck('total', 'difficulty')
            ->all();

        return Inertia::render('dashboard', [
            'in_progress' => $user->resources()
                ->where('status', 'in_progress')
                ->latest('updated_at')
                ->limit(10)
                ->get(['id', 'title', 'type', 'status', 'thumbnail_url']),
            'solved' => [
                'total' => (clone $solved)->count(),
                'by_difficulty' => collect(Difficulty::cases())
                    ->mapWithKeys(fn (Difficulty $d): array => [$d->value => (int) ($byDifficulty[$d->value] ?? 0)]),
            ],
            'recent_attempts' => Attempt::query()
                ->whereIn('problem_id', $user->problems()->select('id'))
                ->with('problem:id,title')
                ->orderByDesc('attempted_at')
                ->orderByDesc('id')
                ->limit(10)
                ->get(['id', 'problem_id', 'result', 'duration_minutes', 'self_rating', 'language', 'attempted_at']),
            'counts' => [
                'resources' => $user->resources()->count(),
                'problems' => $user->problems()->count(),
            ],
        ]);
    }
}
