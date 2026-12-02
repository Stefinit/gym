<?php

namespace Database\Factories;

use App\Enums\Equipment;
use App\Enums\Measurement;
use App\Models\Exercise;
use App\Models\MuscleGroup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Exercise>
 */
class ExerciseFactory extends Factory
{
    protected $model = Exercise::class;

    public function definition(): array
    {
        return [
            'muscle_group_id' => MuscleGroup::factory(),
            'name' => Str::title(fake()->unique()->words(2, true)),
            'description' => null,
            'equipment' => fake()->randomElement(Equipment::cases()),
            'measurement' => Measurement::WeightReps,
            'weight_increment_kg' => fake()->randomElement([1.0, 2.5, 5.0]),
            'is_unilateral' => false,
            'is_active' => true,
        ];
    }

    public function repsOnly(): static
    {
        return $this->state(fn () => ['measurement' => Measurement::RepsOnly]);
    }

    public function time(): static
    {
        return $this->state(fn () => ['measurement' => Measurement::Time]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
