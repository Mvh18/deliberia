<?php

use App\Http\Controllers\AttemptController;
use App\Http\Controllers\ConceptController;
use App\Http\Controllers\ConceptPrerequisiteController;
use App\Http\Controllers\ProblemController;
use App\Http\Controllers\ResourceController;
use Illuminate\Support\Facades\Route;

// Toda la aplicación requiere sesión: la raíz lleva al panel (y los invitados al login).
Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::resource('resources', ResourceController::class);

    Route::resource('problems', ProblemController::class);
    Route::resource('problems.attempts', AttemptController::class)->shallow()->only(['store', 'edit', 'update', 'destroy']);

    Route::resource('concepts', ConceptController::class);
    Route::post('concepts/{concept}/prerequisites', [ConceptPrerequisiteController::class, 'store'])
        ->name('concepts.prerequisites.store');
    Route::delete('concepts/{concept}/prerequisites/{prerequisite}', [ConceptPrerequisiteController::class, 'destroy'])
        ->name('concepts.prerequisites.destroy');
});

require __DIR__.'/settings.php';
