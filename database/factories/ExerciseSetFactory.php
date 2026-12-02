<?php

namespace Database\Factories;

use App\Models\ExerciseSet;
use App\Models\WorkoutExercise;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExerciseSet>
 */
class ExerciseSetFactory extends Factory
{
    protected $model = ExerciseSet::class;

    public function definition(): array
    {
        return [
            'workout_exercise_id' => WorkoutExercise::factory(),
            'set_number' => 1,
            'reps' => 10,
            'weight_kg' => 12.5,
            'duration_seconds' => null,
            'rpe' => 7,
            'is_warmup' => false,
            'completed' => true,
        ];
    }

    public function warmup(): static
    {
        return $this->state(fn () => ['is_warmup' => true]);
    }

    public function incomplete(): static
    {
        return $this->state(fn () => ['completed' => false]);
    }
}
