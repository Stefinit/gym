<?php

use App\Filament\Pages\AntrenamentActiv;
use App\Models\Exercise;
use App\Models\User;
use App\Models\WorkoutExercise;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    config(['anthropic.api_key' => null]);
    $this->user = User::factory()->create();
    actingAs($this->user);
    Filament::setCurrentPanel('app');
});

it('renders the start screen when there is no active workout', function () {
    Livewire::test(AntrenamentActiv::class)
        ->assertOk()
        ->assertSee(__('app.empty_structure'));
});

it('starts the default structure and shows the three blocks', function () {
    Livewire::test(AntrenamentActiv::class)
        ->call('startEmpty')
        ->assertSet('workoutId', fn ($id) => $id !== null)
        ->assertSee('Superset 1')
        ->assertSee('Superset 2')
        ->assertSee('Presă');

    expect($this->user->workouts()->where('status', 'in_progress')->count())->toBe(1);
});

it('resumes an in-progress workout on mount', function () {
    Livewire::test(AntrenamentActiv::class)->call('startEmpty');

    // A fresh page instance should pick the in-progress workout back up.
    Livewire::test(AntrenamentActiv::class)
        ->assertSet('workoutId', fn ($id) => $id !== null)
        ->assertSee('Superset 1');
});

it('logs a set and autosaves, then completes it', function () {
    $exercise = Exercise::factory()->create();

    $component = Livewire::test(AntrenamentActiv::class)->call('startEmpty');
    $workout = $this->user->workouts()->where('status', 'in_progress')->first();
    $block = $workout->blocks->first();

    // Add an exercise slot and a round.
    $component->call('addExerciseSlot', $block->id);
    $we = WorkoutExercise::where('workout_block_id', $block->id)->first();
    $component->call('selectExercise', $we->id, $exercise->id)
        ->call('addRound', $we->id);

    $set = $we->sets()->first();

    $component->set("sets.{$set->id}.reps", 12)
        ->set("sets.{$set->id}.weight", 25)
        ->call('completeSet', $set->id);

    $set->refresh();
    expect($set->reps)->toBe(12)
        ->and((float) $set->weight_kg)->toBe(25.0)
        ->and($set->completed)->toBeTrue();
});

it('finishes the workout through the page action and returns to the start screen', function () {
    $exercise = Exercise::factory()->create();

    $component = Livewire::test(AntrenamentActiv::class)->call('startEmpty');
    $workout = $this->user->workouts()->where('status', 'in_progress')->first();
    $block = $workout->blocks->first();

    $component->call('addExerciseSlot', $block->id);
    $we = WorkoutExercise::where('workout_block_id', $block->id)->first();
    $component->call('selectExercise', $we->id, $exercise->id)->call('addRound', $we->id);
    $set = $we->sets()->first();
    $component->set("sets.{$set->id}.reps", 10)->set("sets.{$set->id}.weight", 30)->call('completeSet', $set->id);

    $component->callAction('finish', ['feeling' => 5, 'energy' => 4, 'body_weight_kg' => 71])
        ->assertSet('workoutId', null);

    $workout->refresh();
    expect($workout->status->value)->toBe('completed')
        ->and((float) $workout->body_weight_kg)->toBe(71.0);
});
