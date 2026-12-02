<?php

namespace Database\Seeders;

use App\Models\MuscleGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MuscleGroupSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            ['name' => 'Biceps', 'color' => '#ef4444'],
            ['name' => 'Triceps', 'color' => '#f97316'],
            ['name' => 'Piept', 'color' => '#f59e0b'],
            ['name' => 'Spate', 'color' => '#22c55e'],
            ['name' => 'Umeri', 'color' => '#14b8a6'],
            ['name' => 'Picioare', 'color' => '#3b82f6'],
            ['name' => 'Fesieri', 'color' => '#8b5cf6'],
            ['name' => 'Gambe', 'color' => '#ec4899'],
            ['name' => 'Antebrațe', 'color' => '#a3a3a3'],
            ['name' => 'Abdomen (Presă)', 'color' => '#64748b'],
        ];

        foreach ($groups as $i => $group) {
            MuscleGroup::updateOrCreate(
                ['slug' => Str::slug($group['name'])],
                [
                    'name' => $group['name'],
                    'color' => $group['color'],
                    'sort_order' => $i + 1,
                ],
            );
        }
    }
}
