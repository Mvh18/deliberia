<?php

use App\Http\Controllers\AttemptController;
use App\Http\Controllers\ConceptController;
use App\Http\Controllers\ConceptPrerequisiteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LearningPathController;
use App\Http\Controllers\LearningPathItemController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\ProblemController;
use App\Http\Controllers\ResourceController;
use Illuminate\Support\Facades\Route;

// Toda la aplicación requiere sesión: la raíz lleva al panel (y los invitados al login).
Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::resource('resources', ResourceController::class);
    Route::post('resources/{resource}/notes', [NoteController::class, 'storeForResource'])->name('resources.notes.store');
    Route::post('problems/{problem}/notes', [NoteController::class, 'storeForProblem'])->name('problems.notes.store');
    Route::post('concepts/{concept}/notes', [NoteController::class, 'storeForConcept'])->name('concepts.notes.store');
    Route::put('notes/{note}', [NoteController::class, 'update'])->name('notes.update');
    Route::delete('notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');

    Route::resource('problems', ProblemController::class);
    Route::resource('problems.attempts', AttemptController::class)->shallow()->only(['store', 'edit', 'update', 'destroy']);

    Route::resource('learning-paths', LearningPathController::class);
    Route::post('learning-paths/{learning_path}/items', [LearningPathItemController::class, 'store'])
        ->name('learning-paths.items.store');
    Route::put('learning-paths/{learning_path}/items/order', [LearningPathItemController::class, 'reorder'])
        ->name('learning-paths.items.reorder');
    Route::delete('learning-paths/{learning_path}/items/{item}', [LearningPathItemController::class, 'destroy'])
        ->name('learning-paths.items.destroy');

    Route::resource('concepts', ConceptController::class);
    Route::post('concepts/{concept}/prerequisites', [ConceptPrerequisiteController::class, 'store'])
        ->name('concepts.prerequisites.store');
    Route::delete('concepts/{concept}/prerequisites/{prerequisite}', [ConceptPrerequisiteController::class, 'destroy'])
        ->name('concepts.prerequisites.destroy');
});

require __DIR__.'/settings.php';
