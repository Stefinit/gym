<?php

use App\Enums\BlockType;
use App\Enums\WorkoutStatus;
use App\Models\Exercise;
use App\Models\ExerciseSet;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutBlock;
use App\Models\WorkoutExercise;
use App\Models\WorkoutTemplate;
use App\Models\WorkoutTemplateBlock;
use App\Models\WorkoutTemplateExercise;
use App\Services\WorkoutService;

it('creates the default session structure (2 supersets + Presă)', function () {
    $user = User::factory()->create();

    $workout = app(WorkoutService::class)->createDefault($user);

    expect($workout->status)->toBe(WorkoutStatus::InProgress)
        ->and($workout->blocks)->toHaveCount(3);

    $blocks = $workout->blocks;
    expect($blocks[0]->type)->toBe(BlockType::Superset)
        ->and($blocks[0]->planned_rounds)->toBe(3)
        ->and($blocks[2]->type)->toBe(BlockType::Abs)
        ->and($blocks[2]->planned_rounds)->toBe(4);
});

it('creates a workout from a template copying blocks and exercises', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    $template = WorkoutTemplate::factory()->for($user)->create();
    $block = WorkoutTemplateBlock::factory()->for($template, 'template')->create();
    WorkoutTemplateExercise::factory()->for($block, 'block')->create([
        'exercise_id' => $exercise->id,
        'target_reps' => 12,
        'target_weight_kg' => 30,
    ]);

    $workout = app(WorkoutService::class)->createFromTemplate($user, $template);

    expect($workout->blocks)->toHaveCount(1)
        ->and($workout->blocks[0]->exercises)->toHaveCount(1)
        ->and($workout->blocks[0]->exercises[0]->exercise_id)->toBe($exercise->id)
        ->and($workout->blocks[0]->exercises[0]->target_reps)->toBe(12);
});

it('finishes a workout, marks it completed and recomputes PRs', function () {
    config(['anthropic.api_key' => null]); // AI disabled → no network
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    $workout = Workout::factory()->for($user)->inProgress()->create();
    $block = WorkoutBlock::factory()->for($workout)->create();
    $we = WorkoutExercise::factory()->for($block, 'block')->for($exercise)->create();
    ExerciseSet::factory()->for($we)->create(['reps' => 10, 'weight_kg' => 50, 'completed' => true]);

    $newPrs = app(WorkoutService::class)->finish($workout, [
        'feeling' => 4,
        'energy' => 5,
        'body_weight_kg' => 72.5,
    ]);

    $workout->refresh();

    expect($workout->status)->toBe(WorkoutStatus::Completed)
        ->and($workout->finished_at)->not->toBeNull()
        ->and((float) $workout->body_weight_kg)->toBe(72.5)
        ->and($newPrs)->not->toBeEmpty()
        ->and($user->personalRecords()->count())->toBeGreaterThan(0);
});

it('repeats the last completed workout', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    $old = Workout::factory()->for($user)->create();
    $block = WorkoutBlock::factory()->for($old)->create();
    WorkoutExercise::factory()->for($block, 'block')->for($exercise)->create();

    $repeat = app(WorkoutService::class)->repeatLast($user);

    expect($repeat)->not->toBeNull()
        ->and($repeat->status)->toBe(WorkoutStatus::InProgress)
        ->and($repeat->blocks[0]->exercises[0]->exercise_id)->toBe($exercise->id);
});

it('saves a workout structure as a reusable template', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->create();

    $workout = Workout::factory()->for($user)->create();
    $block = WorkoutBlock::factory()->for($workout)->create();
    WorkoutExercise::factory()->for($block, 'block')->for($exercise)->create();
    $workout->load('blocks.exercises');

    $template = app(WorkoutService::class)->saveAsTemplate($workout, 'Luni full body');

    expect($template->name)->toBe('Luni full body')
        ->and($template->blocks[0]->exercises[0]->exercise_id)->toBe($exercise->id);
});
