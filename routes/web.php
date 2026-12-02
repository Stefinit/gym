<?php

use App\Http\Controllers\ExerciseImageController;
use App\Http\Controllers\WorkoutExportController;
use Illuminate\Support\Facades\Route;

// The Filament "app" panel is mounted at the root path ("/"), so it owns the
// home route (its dashboard, or the login page when unauthenticated).

Route::middleware('auth')->group(function () {
    Route::get('/export/workouts.csv', WorkoutExportController::class)->name('export.workouts');
    Route::get('/exercise-image/{exercise}', ExerciseImageController::class)->name('exercise.image');
});
