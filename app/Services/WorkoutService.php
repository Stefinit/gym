<?php

namespace App\Services;

use App\Enums\BlockType;
use App\Enums\WorkoutStatus;
use App\Models\AiRecommendation;
use App\Models\PersonalRecord;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutTemplate;
use App\Services\Ai\GymCoach;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WorkoutService
{
    public function __construct(
        protected PersonalRecordService $personalRecords,
        protected GymCoach $coach,
    ) {}

    /**
     * The team's default session shape:
     * Superset 1 (3 slots), Superset 2 (3 slots), Presă (2 slots, 4 rounds).
     *
     * @return array<int, array{type: BlockType, label: string, rounds: int, rest: int, slots: int}>
     */
    public function defaultStructure(): array
    {
        return [
            ['type' => BlockType::Superset, 'label' => 'Superset 1', 'rounds' => 3, 'rest' => 90, 'slots' => 3],
            ['type' => BlockType::Superset, 'label' => 'Superset 2', 'rounds' => 3, 'rest' => 90, 'slots' => 3],
            ['type' => BlockType::Abs, 'label' => 'Presă', 'rounds' => 4, 'rest' => 60, 'slots' => 2],
        ];
    }

    /**
     * Create an in-progress workout with the default (empty) structure.
     */
    public function createDefault(User $user): Workout
    {
        return DB::transaction(function () use ($user) {
            $workout = $this->newWorkout($user);

            foreach ($this->defaultStructure() as $position => $block) {
                $workout->blocks()->create([
                    'type' => $block['type'],
                    'label' => $block['label'],
                    'position' => $position,
                    'planned_rounds' => $block['rounds'],
                    'rest_seconds' => $block['rest'],
                ]);
                // Exercise slots are left empty: the user picks them on the page.
            }

            return $workout->fresh('blocks');
        });
    }

    /**
     * Create an in-progress workout from a saved template.
     */
    public function createFromTemplate(User $user, WorkoutTemplate $template): Workout
    {
        return DB::transaction(function () use ($user, $template) {
            $workout = $this->newWorkout($user);

            foreach ($template->blocks as $position => $tBlock) {
                $block = $workout->blocks()->create([
                    'type' => $tBlock->type,
                    'label' => $tBlock->label,
                    'position' => $position,
                    'planned_rounds' => $tBlock->planned_rounds,
                    'rest_seconds' => $tBlock->rest_seconds,
                ]);

                foreach ($tBlock->exercises as $exPos => $tEx) {
                    $block->exercises()->create([
                        'exercise_id' => $tEx->exercise_id,
                        'position' => $exPos,
                        'target_reps' => $tEx->target_reps,
                        'target_weight_kg' => $tEx->target_weight_kg,
                        'notes' => $tEx->notes,
                    ]);
                }
            }

            return $workout->fresh('blocks.exercises');
        });
    }

    /**
     * Build an in-progress workout from a validated AI next_workout plan.
     * The plan's structure is response_json (see GymCoach schema). Unknown
     * exercise IDs must already have been dropped before calling this.
     */
    public function createFromAiPlan(User $user, AiRecommendation $recommendation): Workout
    {
        $plan = $recommendation->response_json ?? [];
        $blocks = $plan['blocks'] ?? [];

        return DB::transaction(function () use ($user, $recommendation, $blocks) {
            $workout = $this->newWorkout($user);
            $workout->ai_recommendation_id = $recommendation->id;
            $workout->save();

            foreach ($blocks as $position => $blockData) {
                $block = $workout->blocks()->create([
                    'type' => $this->blockTypeFrom($blockData['type'] ?? 'superset'),
                    'label' => $blockData['label'] ?? 'Bloc '.($position + 1),
                    'position' => $position,
                    'planned_rounds' => (int) ($blockData['rounds'] ?? 3),
                    'rest_seconds' => (int) ($blockData['rest_seconds'] ?? 90),
                ]);

                foreach (($blockData['exercises'] ?? []) as $exPos => $exData) {
                    $block->exercises()->create([
                        'exercise_id' => (int) $exData['exercise_id'],
                        'position' => $exPos,
                        'target_reps' => isset($exData['target_reps']) ? (int) $exData['target_reps'] : null,
                        'target_weight_kg' => isset($exData['target_weight_kg']) ? (float) $exData['target_weight_kg'] : null,
                        'notes' => $exData['note'] ?? null,
                    ]);
                }
            }

            $recommendation->forceFill(['applied_at' => now()])->save();

            return $workout->fresh('blocks.exercises');
        });
    }

    /**
     * Clone the user's last completed workout as a new in-progress one.
     */
    public function repeatLast(User $user): ?Workout
    {
        $last = Workout::query()
            ->where('user_id', $user->id)
            ->where('status', WorkoutStatus::Completed)
            ->orderByDesc('date')
            ->with('blocks.exercises')
            ->first();

        if (! $last) {
            return null;
        }

        return DB::transaction(function () use ($user, $last) {
            $workout = $this->newWorkout($user);

            foreach ($last->blocks as $position => $srcBlock) {
                $block = $workout->blocks()->create([
                    'type' => $srcBlock->type,
                    'label' => $srcBlock->label,
                    'position' => $position,
                    'planned_rounds' => $srcBlock->planned_rounds,
                    'rest_seconds' => $srcBlock->rest_seconds,
                ]);

                foreach ($srcBlock->exercises as $exPos => $srcEx) {
                    $block->exercises()->create([
                        'exercise_id' => $srcEx->exercise_id,
                        'position' => $exPos,
                        'target_reps' => $srcEx->target_reps,
                        'target_weight_kg' => $srcEx->target_weight_kg,
                    ]);
                }
            }

            return $workout->fresh('blocks.exercises');
        });
    }

    /**
     * Finish a workout: mark completed, recompute PRs, and queue the AI review.
     *
     * @return Collection<int, PersonalRecord> newly set PRs
     */
    public function finish(Workout $workout, array $data = []): Collection
    {
        $workout->forceFill([
            'status' => WorkoutStatus::Completed,
            'finished_at' => now(),
            'feeling' => $data['feeling'] ?? $workout->feeling,
            'energy' => $data['energy'] ?? $workout->energy,
            'body_weight_kg' => $data['body_weight_kg'] ?? $workout->body_weight_kg,
            'notes' => $data['notes'] ?? $workout->notes,
        ])->save();

        $workout->load('blocks.exercises.sets');
        $newPrs = $this->personalRecords->recomputeForWorkout($workout);

        // Queue the AI post-workout review (no-op if the API key is missing).
        if ($this->coach->enabled()) {
            $this->coach->requestPostWorkoutReview($workout);
        }

        return $newPrs;
    }

    /**
     * Save a workout's structure (blocks + exercises, no set data) as a template.
     */
    public function saveAsTemplate(Workout $workout, string $name): WorkoutTemplate
    {
        return DB::transaction(function () use ($workout, $name) {
            $template = WorkoutTemplate::create([
                'user_id' => $workout->user_id,
                'name' => $name,
            ]);

            foreach ($workout->blocks as $position => $block) {
                $tBlock = $template->blocks()->create([
                    'type' => $block->type,
                    'label' => $block->label,
                    'position' => $position,
                    'planned_rounds' => $block->planned_rounds,
                    'rest_seconds' => $block->rest_seconds,
                ]);

                foreach ($block->exercises as $exPos => $ex) {
                    $tBlock->exercises()->create([
                        'exercise_id' => $ex->exercise_id,
                        'position' => $exPos,
                        'target_reps' => $ex->target_reps,
                        'target_weight_kg' => $ex->target_weight_kg,
                        'notes' => $ex->notes,
                    ]);
                }
            }

            return $template;
        });
    }

    /**
     * The user's current in-progress workout, if any.
     */
    public function activeWorkout(User $user): ?Workout
    {
        return Workout::query()
            ->where('user_id', $user->id)
            ->where('status', WorkoutStatus::InProgress)
            ->orderByDesc('created_at')
            ->first();
    }

    protected function newWorkout(User $user): Workout
    {
        return Workout::create([
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'started_at' => now(),
            'status' => WorkoutStatus::InProgress,
        ]);
    }

    protected function blockTypeFrom(string $value): BlockType
    {
        return BlockType::tryFrom($value) ?? BlockType::Superset;
    }
}
