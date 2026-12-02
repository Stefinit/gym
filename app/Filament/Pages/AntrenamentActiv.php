<?php

namespace App\Filament\Pages;

use App\Models\AiRecommendation;
use App\Models\Exercise;
use App\Models\ExerciseSet;
use App\Models\Workout;
use App\Models\WorkoutBlock;
use App\Models\WorkoutExercise;
use App\Models\WorkoutTemplate;
use App\Services\TrainingAnalyzer;
use App\Services\WorkoutService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class AntrenamentActiv extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.antrenament-activ';

    public ?int $workoutId = null;

    /** @var array<int, array{reps: ?string, weight: ?string, duration: ?string, rpe: ?string}> */
    public array $sets = [];

    /** @var array<int, ?int> */
    public array $slot = [];

    public static function getNavigationGroup(): ?string
    {
        return __('nav.antrenament');
    }

    public static function getNavigationLabel(): string
    {
        return __('app.active_workout');
    }

    public function getTitle(): string
    {
        return __('app.active_workout');
    }

    public function mount(): void
    {
        $active = app(WorkoutService::class)->activeWorkout(auth()->user());
        if ($active) {
            $this->loadWorkout($active);
        }
    }

    protected function loadWorkout(Workout $workout): void
    {
        $this->workoutId = $workout->id;
        $this->syncState();
    }

    protected function syncState(): void
    {
        $this->sets = [];
        $this->slot = [];

        if (! $this->workout) {
            return;
        }

        foreach ($this->workout->blocks as $block) {
            foreach ($block->exercises as $we) {
                $this->slot[$we->id] = $we->exercise_id;
                foreach ($we->sets as $set) {
                    $this->sets[$set->id] = [
                        'reps' => $set->reps,
                        'weight' => $set->weight_kg !== null ? (float) $set->weight_kg : null,
                        'duration' => $set->duration_seconds,
                        'rpe' => $set->rpe,
                    ];
                }
            }
        }
    }

    public function getWorkoutProperty(): ?Workout
    {
        if (! $this->workoutId) {
            return null;
        }

        return Workout::with([
            'blocks.exercises.exercise.muscleGroup',
            'blocks.exercises.sets' => fn ($q) => $q->orderBy('set_number'),
        ])->find($this->workoutId);
    }

    // ----- Starting a workout -----

    public function startEmpty(): void
    {
        $workout = app(WorkoutService::class)->createDefault(auth()->user());
        $this->loadWorkout($workout);
    }

    public function startFromTemplate(int $templateId): void
    {
        $template = WorkoutTemplate::where('user_id', auth()->id())->with('blocks.exercises')->find($templateId);
        if ($template) {
            $workout = app(WorkoutService::class)->createFromTemplate(auth()->user(), $template);
            $this->loadWorkout($workout);
        }
    }

    public function startFromAi(): void
    {
        $rec = AiRecommendation::where('user_id', auth()->id())
            ->where('type', 'next_workout')
            ->where('status', 'done')
            ->latest()
            ->first();

        if (! $rec) {
            Notification::make()->title(__('app.no_data'))->warning()->send();

            return;
        }

        $workout = app(WorkoutService::class)->createFromAiPlan(auth()->user(), $rec);
        $this->loadWorkout($workout);
    }

    public function repeatLast(): void
    {
        $workout = app(WorkoutService::class)->repeatLast(auth()->user());
        if ($workout) {
            $this->loadWorkout($workout);
        } else {
            Notification::make()->title(__('app.no_data'))->warning()->send();
        }
    }

    // ----- Editing structure -----

    public function selectExercise(int $workoutExerciseId, ?int $exerciseId): void
    {
        $we = $this->ownedWorkoutExercise($workoutExerciseId);
        if ($we) {
            $we->update(['exercise_id' => $exerciseId]);
            $this->refreshWorkout();
        }
    }

    public function addExerciseSlot(int $blockId): void
    {
        $block = WorkoutBlock::whereHas('workout', fn ($q) => $q->where('user_id', auth()->id()))->find($blockId);
        if (! $block) {
            return;
        }

        $firstExercise = Exercise::active()->orderBy('name')->first();
        $block->exercises()->create([
            'exercise_id' => $firstExercise?->id,
            'position' => (int) $block->exercises()->max('position') + 1,
        ]);
        $this->refreshWorkout();
    }

    public function removeSlot(int $workoutExerciseId): void
    {
        $we = $this->ownedWorkoutExercise($workoutExerciseId);
        $we?->delete();
        $this->refreshWorkout();
    }

    public function addBlock(): void
    {
        if (! $this->workout) {
            return;
        }

        $this->workout->blocks()->create([
            'type' => 'single',
            'label' => 'Bloc '.($this->workout->blocks->count() + 1),
            'position' => (int) $this->workout->blocks()->max('position') + 1,
            'planned_rounds' => 3,
            'rest_seconds' => 90,
        ]);
        $this->refreshWorkout();
    }

    // ----- Logging sets -----

    public function addRound(int $workoutExerciseId): void
    {
        $we = $this->ownedWorkoutExercise($workoutExerciseId);
        if (! $we) {
            return;
        }

        $next = (int) $we->sets()->max('set_number') + 1;
        $last = $we->sets()->orderByDesc('set_number')->first();

        $we->sets()->create([
            'set_number' => $next,
            'reps' => $last?->reps,
            'weight_kg' => $last?->weight_kg,
            'completed' => false,
        ]);
        $this->refreshWorkout();
    }

    public function copyPreviousRound(int $workoutExerciseId): void
    {
        $this->addRound($workoutExerciseId);
    }

    public function updated(string $name, $value): void
    {
        // Autosave any change to a set field.
        if (str_starts_with($name, 'sets.')) {
            [, $setId] = explode('.', $name);
            $this->saveSet((int) $setId);
        }
    }

    public function saveSet(int $setId): void
    {
        $set = $this->ownedSet($setId);
        if (! $set) {
            return;
        }

        $data = $this->sets[$setId] ?? [];
        $set->update([
            'reps' => $data['reps'] !== '' && $data['reps'] !== null ? (int) $data['reps'] : null,
            'weight_kg' => $data['weight'] !== '' && $data['weight'] !== null ? (float) $data['weight'] : null,
            'duration_seconds' => ($data['duration'] ?? null) !== '' && ($data['duration'] ?? null) !== null ? (int) $data['duration'] : null,
            'rpe' => ($data['rpe'] ?? null) !== '' && ($data['rpe'] ?? null) !== null ? (int) $data['rpe'] : null,
        ]);
    }

    public function completeSet(int $setId): void
    {
        $set = $this->ownedSet($setId);
        if (! $set) {
            return;
        }

        $this->saveSet($setId);
        $set->refresh();
        $set->update(['completed' => ! $set->completed]);

        if ($set->completed) {
            $this->maybeStartRest($set);
        }

        $this->refreshWorkout();
    }

    protected function maybeStartRest(ExerciseSet $set): void
    {
        $we = $set->workoutExercise;
        $block = $we->block;

        // After the last exercise of a superset/abs round is done, rest.
        $exercises = $block->exercises()->orderBy('position')->get();
        $isLast = $exercises->last()?->id === $we->id;

        if ($isLast && in_array($block->type->value, ['superset', 'abs'], true)) {
            $this->dispatch('rest-start', seconds: $block->rest_seconds ?? 90);
        }
    }

    // ----- Header actions: finish & save template -----

    protected function getHeaderActions(): array
    {
        if (! $this->workout) {
            return [];
        }

        return [
            Action::make('finish')
                ->label(__('app.finish_workout'))
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->schema([
                    Select::make('feeling')
                        ->label(__('app.feeling'))
                        ->options([1 => '😩 1', 2 => '😕 2', 3 => '😐 3', 4 => '🙂 4', 5 => '🤩 5'])
                        ->default(4),
                    Select::make('energy')
                        ->label(__('app.energy'))
                        ->options([1 => '🔋 1', 2 => '🔋 2', 3 => '🔋 3', 4 => '🔋 4', 5 => '⚡ 5'])
                        ->default(4),
                    TextInput::make('body_weight_kg')
                        ->label(__('app.body_weight'))
                        ->numeric()
                        ->step(0.1),
                    Textarea::make('notes')->label(__('app.notes'))->rows(2),
                ])
                ->action(function (array $data) {
                    $workout = $this->workout;
                    $newPrs = app(WorkoutService::class)->finish($workout, $data);

                    if ($newPrs->isNotEmpty()) {
                        $this->dispatch('pr-celebration');
                        Notification::make()
                            ->title(__('app.congrats_pr'))
                            ->body($newPrs->map(fn ($pr) => $pr->exercise->name.' — '.$pr->type->getLabel())->implode(', '))
                            ->success()
                            ->persistent()
                            ->send();
                    } else {
                        Notification::make()->title(__('app.saved'))->success()->send();
                    }

                    $this->workoutId = null;
                    $this->sets = [];
                    $this->slot = [];
                    unset($this->workout);
                }),

            Action::make('saveTemplate')
                ->label(__('app.save_as_template'))
                ->icon(Heroicon::OutlinedRectangleStack)
                ->color('gray')
                ->schema([
                    TextInput::make('name')->label(__('app.name'))->required(),
                ])
                ->action(function (array $data) {
                    $this->workout->load('blocks.exercises');
                    app(WorkoutService::class)->saveAsTemplate($this->workout, $data['name']);
                    Notification::make()->title(__('app.saved'))->success()->send();
                }),
        ];
    }

    // ----- Helpers for the view -----

    public function templates(): Collection
    {
        return WorkoutTemplate::where('user_id', auth()->id())->orderBy('name')->get();
    }

    public function hasAiPlan(): bool
    {
        return AiRecommendation::where('user_id', auth()->id())
            ->where('type', 'next_workout')->where('status', 'done')->exists();
    }

    /**
     * Flat, searchable list of active exercises for the client-side picker.
     *
     * @return array<int, array{id: int, name: string, group: string}>
     */
    public function exercisePickerOptions(): array
    {
        return Exercise::active()
            ->with('muscleGroup')
            ->orderBy('name')
            ->get()
            ->map(fn (Exercise $e) => [
                'id' => $e->id,
                'name' => $e->name,
                'group' => $e->muscleGroup?->name ?? '—',
            ])
            ->all();
    }

    public function lastPerformance(?int $exerciseId): ?string
    {
        if (! $exerciseId) {
            return null;
        }
        $exercise = Exercise::find($exerciseId);

        return $exercise
            ? app(TrainingAnalyzer::class)->lastPerformanceSummary(auth()->user(), $exercise, $this->workout)
            : null;
    }

    public function progressionHint(?int $exerciseId): ?string
    {
        if (! $exerciseId) {
            return null;
        }
        $exercise = Exercise::find($exerciseId);
        if (! $exercise) {
            return null;
        }

        $suggestion = app(TrainingAnalyzer::class)->progressionForExercise(auth()->user(), $exercise);

        return $suggestion ? __('app.try_weight', ['weight' => $suggestion['suggested_weight']]) : null;
    }

    protected function refreshWorkout(): void
    {
        unset($this->workout);
        $this->syncState();
    }

    protected function ownedWorkoutExercise(int $id): ?WorkoutExercise
    {
        return WorkoutExercise::whereHas('block.workout', fn ($q) => $q->where('user_id', auth()->id()))->find($id);
    }

    protected function ownedSet(int $id): ?ExerciseSet
    {
        return ExerciseSet::whereHas('workoutExercise.block.workout', fn ($q) => $q->where('user_id', auth()->id()))->find($id);
    }
}
