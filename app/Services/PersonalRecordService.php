<?php

namespace App\Services;

use App\Enums\PrType;
use App\Models\ExerciseSet;
use App\Models\PersonalRecord;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Support\Collection;

class PersonalRecordService
{
    /**
     * Recompute every personal record for a user from their completed sets.
     * Returns the PRs that were newly set or improved during the given workout
     * (used to show celebrations).
     *
     * @return Collection<int, PersonalRecord>
     */
    public function recomputeForWorkout(Workout $workout): Collection
    {
        $user = $workout->user;

        // Exercises touched in this workout.
        $exerciseIds = $workout->blocks
            ->flatMap(fn ($block) => $block->exercises)
            ->pluck('exercise_id')
            ->unique()
            ->values();

        $newlyAchieved = collect();

        foreach ($exerciseIds as $exerciseId) {
            $improved = $this->recomputeForExercise($user, (int) $exerciseId, $workout);
            $newlyAchieved = $newlyAchieved->merge($improved);
        }

        return $newlyAchieved;
    }

    /**
     * Recompute the four PR types for one user+exercise across all completed,
     * non-warmup sets. Returns records whose best set belongs to $withinWorkout
     * (i.e. achieved now), so the caller can celebrate.
     *
     * @return Collection<int, PersonalRecord>
     */
    public function recomputeForExercise(User $user, int $exerciseId, ?Workout $withinWorkout = null): Collection
    {
        /** @var Collection<int, ExerciseSet> $sets */
        $sets = ExerciseSet::query()
            ->whereHas('workoutExercise', function ($q) use ($exerciseId, $user) {
                $q->where('exercise_id', $exerciseId)
                    ->whereHas('block.workout', function ($w) use ($user) {
                        $w->where('user_id', $user->id)
                            ->where('status', 'completed');
                    });
            })
            ->where('completed', true)
            ->where('is_warmup', false)
            ->with('workoutExercise.block.workout')
            ->get();

        if ($sets->isEmpty()) {
            return collect();
        }

        $candidates = [
            PrType::MaxWeight->value => $this->bestBy($sets, fn (ExerciseSet $s) => $s->weight_kg ? (float) $s->weight_kg : null),
            PrType::MaxReps->value => $this->bestBy($sets, fn (ExerciseSet $s) => $s->reps ?: null),
            PrType::Est1Rm->value => $this->bestBy($sets, fn (ExerciseSet $s) => $s->estimated1Rm()),
            PrType::MaxVolume->value => $this->bestBy($sets, fn (ExerciseSet $s) => $s->volume() ?: null),
        ];

        $newly = collect();

        foreach ($candidates as $type => $best) {
            if (! $best) {
                continue;
            }

            [$value, $set] = $best;

            $pr = PersonalRecord::updateOrCreate(
                ['user_id' => $user->id, 'exercise_id' => $exerciseId, 'type' => $type],
                [
                    'value' => $value,
                    'exercise_set_id' => $set->id,
                    'achieved_on' => $set->workoutExercise->block->workout->date,
                ],
            );

            if ($withinWorkout
                && $set->workoutExercise->block->workout_id === $withinWorkout->id
                && $pr->wasChanged(['value', 'exercise_set_id'])) {
                $newly->push($pr);
            } elseif ($withinWorkout && $pr->wasRecentlyCreated
                && $set->workoutExercise->block->workout_id === $withinWorkout->id) {
                $newly->push($pr);
            }
        }

        return $newly;
    }

    /**
     * @param  Collection<int, ExerciseSet>  $sets
     * @return array{0: float, 1: ExerciseSet}|null
     */
    protected function bestBy(Collection $sets, callable $metric): ?array
    {
        $best = null;
        $bestSet = null;

        foreach ($sets as $set) {
            $val = $metric($set);
            if ($val === null) {
                continue;
            }
            if ($best === null || $val > $best) {
                $best = (float) $val;
                $bestSet = $set;
            }
        }

        return $best !== null ? [$best, $bestSet] : null;
    }
}
