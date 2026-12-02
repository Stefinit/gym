<?php

namespace Database\Factories;

use App\Enums\BlockType;
use App\Models\WorkoutTemplate;
use App\Models\WorkoutTemplateBlock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkoutTemplateBlock>
 */
class WorkoutTemplateBlockFactory extends Factory
{
    protected $model = WorkoutTemplateBlock::class;

    public function definition(): array
    {
        return [
            'workout_template_id' => WorkoutTemplate::factory(),
            'type' => BlockType::Superset,
            'label' => 'Superset 1',
            'position' => 0,
            'planned_rounds' => 3,
            'rest_seconds' => 90,
        ];
    }
}
