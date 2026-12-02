<?php

namespace Database\Factories;

use App\Enums\BlockType;
use App\Models\Workout;
use App\Models\WorkoutBlock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkoutBlock>
 */
class WorkoutBlockFactory extends Factory
{
    protected $model = WorkoutBlock::class;

    public function definition(): array
    {
        return [
            'workout_id' => Workout::factory(),
            'type' => BlockType::Superset,
            'label' => 'Superset 1',
            'position' => 0,
            'planned_rounds' => 3,
            'rest_seconds' => 90,
        ];
    }

    public function abs(): static
    {
        return $this->state(fn () => [
            'type' => BlockType::Abs,
            'label' => 'Presă',
            'planned_rounds' => 4,
        ]);
    }
}
