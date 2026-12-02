<?php

namespace Database\Factories;

use App\Models\Exercise;
use App\Models\WorkoutTemplateBlock;
use App\Models\WorkoutTemplateExercise;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkoutTemplateExercise>
 */
class WorkoutTemplateExerciseFactory extends Factory
{
    protected $model = WorkoutTemplateExercise::class;

    public function definition(): array
    {
        return [
            'workout_template_block_id' => WorkoutTemplateBlock::factory(),
            'exercise_id' => Exercise::factory(),
            'position' => 0,
            'target_reps' => 10,
            'target_weight_kg' => 12.5,
        ];
    }
}
