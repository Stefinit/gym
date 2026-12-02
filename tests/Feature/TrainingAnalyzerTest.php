<?php

use App\Enums\PrType;
use App\Models\Exercise;
use App\Models\ExerciseSet;
use App\Models\MuscleGroup;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutBlock;
use App\Models\WorkoutExercise;
use App\Services\PersonalRecordService;
use App\Services\TrainingAnalyzer;

/**
 * Build a completed workout with one exercise and the given sets.
 *
 * @param  array<int, array{reps:int, weight:float, rpe?:int}>  $sets
 */
function loggedExercise(User $user, Exercise $exercise, array $sets, string $date): WorkoutExercise
{
    $workout = Workout::factory()->for($user)->on($date)->create();
    $block = WorkoutBlock::factory()->for($workout)->create();
    $we = WorkoutExercise::factory()->for($block, 'block')->for($exercise)->create();

    foreach ($sets as $i => $s) {
        ExerciseSet::factory()->for($we)->create([
            'set_number' => $i + 1,
            'reps' => $s['reps'],
            'weight_kg' => $s['weight'],
            'rpe' => $s['rpe'] ?? 7,
            'completed' => true,
            'is_warmup' => false,
        ]);
    }

    return $we;
}

it('computes Epley estimated 1RM', function () {
    $analyzer = app(TrainingAnalyzer::class);

    // 100kg x 10 => 100 * (1 + 10/30) = 133.33
    expect($analyzer->estimated1Rm(100, 10))->toBe(133.33)
        ->and($analyzer->estimated1Rm(0, 10))->toBe(0.0)
        ->and($analyzer->estimated1Rm(50, 0))->toBe(0.0);
});

it('summarises the last performance of an exercise', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    loggedExercise($user, $exercise, [
        ['reps' => 10, 'weight' => 12.5],
        ['reps' => 10, 'weight' => 12.5],
        ['reps' => 10, 'weight' => 12.5],
    ], now()->subDays(5)->toDateString());

    $summary = app(TrainingAnalyzer::class)->lastPerformanceSummary($user, $exercise);

    expect($summary)->toContain('3×10 @ 12.5 kg');
});

it('returns null last performance when there is no history', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    expect(app(TrainingAnalyzer::class)->lastPerformanceSummary($user, $exercise))->toBeNull();
});

it('flags a progression candidate after two easy sessions at target reps', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create(['weight_increment_kg' => 2.5]);

    foreach ([now()->subDays(7), now()->subDays(3)] as $date) {
        loggedExercise($user, $exercise, [
            ['reps' => 12, 'weight' => 20, 'rpe' => 7],
            ['reps' => 12, 'weight' => 20, 'rpe' => 8],
        ], $date->toDateString());
    }

    $candidate = app(TrainingAnalyzer::class)->progressionForExercise($user, $exercise);

    expect($candidate)->not->toBeNull()
        ->and($candidate['action'])->toBe('increase')
        ->and($candidate['suggested_weight'])->toBe(22.5);
});

it('does not flag progression when effort is high', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    foreach ([now()->subDays(7), now()->subDays(3)] as $date) {
        loggedExercise($user, $exercise, [
            ['reps' => 10, 'weight' => 20, 'rpe' => 10],
        ], $date->toDateString());
    }

    expect(app(TrainingAnalyzer::class)->progressionForExercise($user, $exercise))->toBeNull();
});

it('detects neglected muscle groups', function () {
    $user = User::factory()->create();
    $trained = MuscleGroup::factory()->create(['name' => 'Piept']);
    $neglected = MuscleGroup::factory()->create(['name' => 'Spate']);

    $exercise = Exercise::factory()->for($trained, 'muscleGroup')->create();
    loggedExercise($user, $exercise, [['reps' => 10, 'weight' => 40]], now()->subDay()->toDateString());

    $names = app(TrainingAnalyzer::class)->neglectedGroups($user, 7)
        ->map(fn ($r) => $r['group']->name);

    expect($names)->toContain('Spate')
        ->and($names)->not->toContain('Piept');
});

it('recomputes personal records from a finished workout', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    $we = loggedExercise($user, $exercise, [
        ['reps' => 8, 'weight' => 40],
        ['reps' => 10, 'weight' => 42.5],
    ], now()->toDateString());

    $workout = $we->block->workout;
    $newly = app(PersonalRecordService::class)->recomputeForWorkout($workout);

    $maxWeight = $user->personalRecords()->where('type', PrType::MaxWeight)->first();

    expect($maxWeight)->not->toBeNull()
        ->and((float) $maxWeight->value)->toBe(42.5)
        ->and($newly)->not->toBeEmpty();
});
