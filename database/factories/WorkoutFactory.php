<?php

namespace Database\Factories;

use App\Enums\WorkoutStatus;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Workout>
 */
class WorkoutFactory extends Factory
{
    protected $model = Workout::class;

    public function definition(): array
    {
        $date = fake()->dateTimeBetween('-6 weeks', 'now');

        return [
            'user_id' => User::factory(),
            'date' => $date,
            'started_at' => $date,
            'finished_at' => (clone $date)->modify('+1 hour'),
            'status' => WorkoutStatus::Completed,
            'feeling' => fake()->numberBetween(3, 5),
            'energy' => fake()->numberBetween(3, 5),
            'body_weight_kg' => fake()->randomFloat(1, 55, 90),
            'notes' => null,
        ];
    }

    public function inProgress(): static
    {
        return $this->state(fn () => [
            'status' => WorkoutStatus::InProgress,
            'finished_at' => null,
        ]);
    }

    public function on(string $date): static
    {
        return $this->state(fn () => [
            'date' => $date,
            'started_at' => $date,
            'finished_at' => $date,
        ]);
    }
}
