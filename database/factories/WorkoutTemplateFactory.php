<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WorkoutTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkoutTemplate>
 */
class WorkoutTemplateFactory extends Factory
{
    protected $model = WorkoutTemplate::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Full body '.fake()->randomNumber(2),
        ];
    }
}
