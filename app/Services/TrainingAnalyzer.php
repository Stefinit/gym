<?php

namespace App\Services;

use App\Models\Exercise;
use App\Models\ExerciseSet;
use App\Models\MuscleGroup;
use App\Models\User;
use App\Models\Workout;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * All training math lives here so Claude only has to reason and explain.
 */
class TrainingAnalyzer
{
    /**
     * Epley estimated one-rep max.
     */
    public function estimated1Rm(float $weight, int $reps): float
    {
        if ($reps <= 0 || $weight <= 0) {
            return 0.0;
        }

        return round($weight * (1 + $reps / 30), 2);
    }

    /**
     * The user's most recent completed performance of an exercise, as sets.
     * Returns null when there is no history.
     *
     * @return array{date: CarbonImmutable, sets: Collection<int, ExerciseSet>}|null
     */
    public function lastPerformance(User $user, Exercise $exercise, ?Workout $excluding = null): ?array
    {
        $query = ExerciseSet::query()
            ->where('completed', true)
            ->where('is_warmup', false)
            ->whereHas('workoutExercise', function ($q) use ($exercise, $user, $excluding) {
                $q->where('exercise_id', $exercise->id)
                    ->whereHas('block.workout', function ($w) use ($user, $excluding) {
                        $w->where('user_id', $user->id)->where('status', 'completed');
                        if ($excluding) {
                            $w->where('id', '!=', $excluding->id);
                        }
                    });
            })
            ->with('workoutExercise.block.workout')
            ->get();

        if ($query->isEmpty()) {
            return null;
        }

        $byWorkout = $query->groupBy(fn (ExerciseSet $s) => $s->workoutExercise->block->workout_id);

        $latest = $query
            ->sortByDesc(fn (ExerciseSet $s) => $s->workoutExercise->block->workout->date->timestamp)
            ->first();

        $workoutId = $latest->workoutExercise->block->workout_id;
        $sets = $byWorkout->get($workoutId)->sortBy('set_number')->values();

        return [
            'date' => CarbonImmutable::parse($latest->workoutExercise->block->workout->date),
            'sets' => $sets,
        ];
    }

    /**
     * Human-readable summary like "3×10 @ 12.5 kg (12.11)".
     */
    public function lastPerformanceSummary(User $user, Exercise $exercise, ?Workout $excluding = null): ?string
    {
        $last = $this->lastPerformance($user, $exercise, $excluding);
        if (! $last) {
            return null;
        }

        /** @var Collection<int, ExerciseSet> $sets */
        $sets = $last['sets'];
        $date = $last['date']->format('d.m');

        // Group identical reps×weight sets: e.g. 3×10 @ 12.5 kg.
        $grouped = $sets->groupBy(fn (ExerciseSet $s) => $s->reps.'|'.(float) $s->weight_kg);

        $parts = $grouped->map(function (Collection $group) {
            $count = $group->count();
            /** @var ExerciseSet $s */
            $s = $group->first();

            if ($s->duration_seconds) {
                return $count.'×'.$s->duration_seconds.'s';
            }

            $piece = $count.'×'.$s->reps;
            if ($s->weight_kg) {
                $piece .= ' @ '.$this->trimKg((float) $s->weight_kg).' kg';
            }

            return $piece;
        })->implode(', ');

        return "{$parts} ({$date})";
    }

    /**
     * Last N completed sessions of an exercise with their working sets.
     *
     * @return Collection<int, array{date: CarbonImmutable, sets: Collection<int, ExerciseSet>, best_1rm: float, best_weight: float}>
     */
    public function exerciseHistory(User $user, Exercise $exercise, int $limit = 10): Collection
    {
        $sets = ExerciseSet::query()
            ->where('completed', true)
            ->where('is_warmup', false)
            ->whereHas('workoutExercise', function ($q) use ($exercise, $user) {
                $q->where('exercise_id', $exercise->id)
                    ->whereHas('block.workout', function ($w) use ($user) {
                        $w->where('user_id', $user->id)->where('status', 'completed');
                    });
            })
            ->with('workoutExercise.block.workout')
            ->get();

        return $sets
            ->groupBy(fn (ExerciseSet $s) => $s->workoutExercise->block->workout_id)
            ->map(function (Collection $group) {
                $workout = $group->first()->workoutExercise->block->workout;
                $best1rm = 0.0;
                $bestWeight = 0.0;
                foreach ($group as $s) {
                    $best1rm = max($best1rm, $s->estimated1Rm() ?? 0);
                    $bestWeight = max($bestWeight, $s->weight_kg ? (float) $s->weight_kg : 0);
                }

                return [
                    'date' => CarbonImmutable::parse($workout->date),
                    'sets' => $group->sortBy('set_number')->values(),
                    'best_1rm' => round($best1rm, 2),
                    'best_weight' => round($bestWeight, 2),
                ];
            })
            ->sortByDesc('date')
            ->take($limit)
            ->values();
    }

    /**
     * Trend over the last sessions for an exercise, based on estimated 1RM.
     */
    public function trend(User $user, Exercise $exercise): string
    {
        $history = $this->exerciseHistory($user, $exercise, 3)->sortBy('date')->values();

        if ($history->count() < 2) {
            return 'flat';
        }

        $first = $history->first()['best_1rm'];
        $last = $history->last()['best_1rm'];

        if ($first <= 0) {
            return 'flat';
        }

        $change = ($last - $first) / $first;

        return $change > 0.02 ? 'up' : ($change < -0.02 ? 'down' : 'flat');
    }

    /**
     * Rule-based progression candidates: exercises where all working sets hit
     * the target reps at the same weight with RPE <= 8 across the last 2
     * sessions. Returns a suggestion to add one weight increment.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function progressionCandidates(User $user): Collection
    {
        $exerciseIds = ExerciseSet::query()
            ->where('completed', true)
            ->where('is_warmup', false)
            ->whereHas('workoutExercise.block.workout', function ($w) use ($user) {
                $w->where('user_id', $user->id)->where('status', 'completed');
            })
            ->with('workoutExercise')
            ->get()
            ->pluck('workoutExercise.exercise_id')
            ->unique();

        $candidates = collect();

        foreach ($exerciseIds as $exerciseId) {
            $exercise = Exercise::find($exerciseId);
            if (! $exercise) {
                continue;
            }

            $suggestion = $this->progressionForExercise($user, $exercise);
            if ($suggestion) {
                $candidates->push($suggestion);
            }
        }

        return $candidates;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function progressionForExercise(User $user, Exercise $exercise): ?array
    {
        $history = $this->exerciseHistory($user, $exercise, 2);

        if ($history->count() < 2) {
            return null;
        }

        $readyToProgress = true;
        $topWeight = 0.0;

        foreach ($history as $session) {
            /** @var Collection<int, ExerciseSet> $working */
            $working = $session['sets']->filter(fn (ExerciseSet $s) => $s->weight_kg && $s->reps);
            if ($working->isEmpty()) {
                $readyToProgress = false;
                break;
            }

            $topWeight = max($topWeight, (float) $working->max('weight_kg'));

            // Require target reps hit (>=) and low/moderate effort.
            $allLowRpe = $working->every(fn (ExerciseSet $s) => $s->rpe === null || $s->rpe <= 8);
            $hitReps = $working->contains(fn (ExerciseSet $s) => $s->reps >= 10);

            if (! ($allLowRpe && $hitReps)) {
                $readyToProgress = false;
                break;
            }
        }

        if (! $readyToProgress || $topWeight <= 0) {
            return null;
        }

        $increment = (float) $exercise->weight_increment_kg;

        return [
            'exercise_id' => $exercise->id,
            'exercise' => $exercise->name,
            'current_weight' => round($topWeight, 2),
            'suggested_weight' => round($topWeight + $increment, 2),
            'action' => 'increase',
            'reason' => 'Toate seriile la țintă cu RPE ≤ 8 în ultimele 2 sesiuni.',
        ];
    }

    /**
     * Muscle groups not trained in the last N days (default 7).
     *
     * @return Collection<int, array{group: MuscleGroup, days_since: int|null}>
     */
    public function neglectedGroups(User $user, int $days = 7): Collection
    {
        $groups = MuscleGroup::orderBy('sort_order')->get();
        $threshold = now()->subDays($days)->startOfDay();

        return $groups->map(function (MuscleGroup $group) use ($user) {
            $lastDate = $this->lastTrainedDate($user, $group);

            return [
                'group' => $group,
                'days_since' => $lastDate ? (int) $lastDate->diffInDays(now()) : null,
            ];
        })->filter(function (array $row) use ($threshold) {
            return $row['days_since'] === null
                || now()->subDays($row['days_since'])->lt($threshold);
        })->values();
    }

    public function lastTrainedDate(User $user, MuscleGroup $group): ?CarbonImmutable
    {
        $date = Workout::query()
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->whereHas('blocks.exercises.exercise', fn ($q) => $q->where('muscle_group_id', $group->id))
            ->max('date');

        return $date ? CarbonImmutable::parse($date) : null;
    }

    /**
     * Weekly training volume per muscle group for the last N weeks.
     *
     * @return array<string, array<string, float>> [weekLabel => [groupName => volume]]
     */
    public function weeklyVolumeByGroup(User $user, int $weeks = 8): array
    {
        $start = now()->subWeeks($weeks - 1)->startOfWeek();

        $workouts = Workout::query()
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->where('date', '>=', $start->toDateString())
            ->with('blocks.exercises.exercise.muscleGroup', 'blocks.exercises.sets')
            ->get();

        $data = [];

        foreach ($workouts as $workout) {
            $week = CarbonImmutable::parse($workout->date)->startOfWeek()->format('d.m');

            foreach ($workout->blocks as $block) {
                foreach ($block->exercises as $we) {
                    $groupName = $we->exercise?->muscleGroup?->name ?? '—';
                    foreach ($we->sets as $set) {
                        if ($set->completed && ! $set->is_warmup) {
                            $data[$week][$groupName] = ($data[$week][$groupName] ?? 0) + $set->volume();
                        }
                    }
                }
            }
        }

        return $data;
    }

    public function weeklyVolume(User $user, CarbonImmutable $weekStart): float
    {
        $workouts = Workout::query()
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->whereBetween('date', [$weekStart->toDateString(), $weekStart->endOfWeek()->toDateString()])
            ->with('blocks.exercises.sets')
            ->get();

        return round($workouts->sum(fn (Workout $w) => $w->totalVolume()), 2);
    }

    /**
     * Streak = consecutive weeks (ending this week) with >= 2 completed workouts.
     */
    public function currentStreak(User $user): int
    {
        $streak = 0;
        $week = now()->startOfWeek();

        for ($i = 0; $i < 52; $i++) {
            $count = Workout::query()
                ->where('user_id', $user->id)
                ->where('status', 'completed')
                ->whereBetween('date', [
                    $week->copy()->toDateString(),
                    $week->copy()->endOfWeek()->toDateString(),
                ])
                ->count();

            if ($count >= 2) {
                $streak++;
                $week = $week->subWeek();
            } else {
                // Allow the current (possibly unfinished) week to not break the streak.
                if ($i === 0) {
                    $week = $week->subWeek();

                    continue;
                }
                break;
            }
        }

        return $streak;
    }

    /**
     * Compact JSON-ready context for Claude. Abbreviated keys to save tokens.
     *
     * @return array<string, mixed>
     */
    public function compactContext(User $user): array
    {
        $workouts = Workout::query()
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->orderByDesc('date')
            ->limit(10)
            ->with('blocks.exercises.exercise.muscleGroup', 'blocks.exercises.sets')
            ->get();

        $recent = $workouts->map(function (Workout $w) {
            return [
                'd' => $w->date->format('Y-m-d'),
                'feel' => $w->feeling,
                'en' => $w->energy,
                'bw' => $w->body_weight_kg ? (float) $w->body_weight_kg : null,
                'blk' => $w->blocks->map(function ($block) {
                    return [
                        't' => $block->type->value,
                        'lbl' => $block->label,
                        'ex' => $block->exercises->map(function ($we) {
                            return [
                                'id' => $we->exercise_id,
                                'n' => $we->exercise?->name,
                                'mg' => $we->exercise?->muscleGroup?->name,
                                's' => $we->sets
                                    ->where('completed', true)
                                    ->where('is_warmup', false)
                                    ->map(fn ($s) => trim(($s->reps ?? '0').'x'.($s->weight_kg ? $this->trimKg((float) $s->weight_kg) : ($s->duration_seconds ? $s->duration_seconds.'s' : 'bw')).($s->rpe ? '@rpe'.$s->rpe : '')))
                                    ->values(),
                            ];
                        })->values(),
                    ];
                })->values(),
            ];
        })->values();

        // Per-muscle-group status.
        $groups = MuscleGroup::orderBy('sort_order')->get()->map(function (MuscleGroup $g) use ($user) {
            $last = $this->lastTrainedDate($user, $g);

            return [
                'g' => $g->name,
                'days' => $last ? (int) $last->diffInDays(now()) : null,
            ];
        })->values();

        return [
            'profile' => [
                'name' => $user->name,
                'goal' => $user->goal?->value,
                'notes' => $user->experience_notes,
                'age' => $user->age(),
                'height_cm' => $user->height_cm,
            ],
            'recent_workouts' => $recent,
            'muscle_groups' => $groups,
            'progression_candidates' => $this->progressionCandidates($user)->values(),
        ];
    }

    private function trimKg(float $kg): string
    {
        return rtrim(rtrim(number_format($kg, 2, '.', ''), '0'), '.');
    }
}
