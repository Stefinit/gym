<?php

namespace Database\Factories;

use App\Enums\PrType;
use App\Models\Exercise;
use App\Models\PersonalRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PersonalRecord>
 */
class PersonalRecordFactory extends Factory
{
    protected $model = PersonalRecord::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'exercise_id' => Exercise::factory(),
            'type' => PrType::MaxWeight,
            'value' => 50,
            'achieved_on' => now(),
        ];
    }
}
