<?php

namespace Database\Factories;

use App\Enums\AiStatus;
use App\Enums\AiType;
use App\Models\AiRecommendation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiRecommendation>
 */
class AiRecommendationFactory extends Factory
{
    protected $model = AiRecommendation::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => AiType::NextWorkout,
            'input_hash' => fake()->sha256(),
            'input_snapshot' => ['stub' => true],
            'response_text' => 'Recomandare de test.',
            'response_json' => null,
            'model' => 'claude-sonnet-5-5',
            'input_tokens' => 1000,
            'output_tokens' => 500,
            'status' => AiStatus::Done,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => AiStatus::Pending, 'response_text' => null]);
    }
}
