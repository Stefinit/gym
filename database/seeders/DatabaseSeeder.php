<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Runs on every `migrate --seed`. The demo workout history is intentionally
     * NOT included here (see DemoWorkoutSeeder) so production stays clean.
     */
    public function run(): void
    {
        $this->call([
            MuscleGroupSeeder::class,
            ExerciseSeeder::class,
            ExerciseTechniqueSeeder::class,
            UserSeeder::class,
        ]);
    }
}
