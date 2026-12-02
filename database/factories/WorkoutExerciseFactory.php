<?php

namespace Database\Factories;

use App\Models\Exercise;
use App\Models\WorkoutBlock;
use App\Models\WorkoutExercise;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkoutExercise>
 */
class WorkoutExerciseFactory extends Factory
{
    protected $model = WorkoutExercise::class;

    public function definition(): array
    {
        return [
            'workout_block_id' => WorkoutBlock::factory(),
            'exercise_id' => Exercise::factory(),
            'position' => 0,
            'target_reps' => 10,
            'target_weight_kg' => 12.5,
        ];
    }
}
