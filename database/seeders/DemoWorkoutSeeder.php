<?php

namespace Database\Seeders;

use App\Enums\BlockType;
use App\Enums\WorkoutStatus;
use App\Models\Exercise;
use App\Models\User;
use App\Models\Workout;
use App\Services\PersonalRecordService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Seeds ~6 weeks of realistic, gradually progressing history for both users so
 * charts, PRs and the AI coach have something to work with.
 *
 * NOT run by default — call it explicitly:
 *   php artisan db:seed --class=DemoWorkoutSeeder
 */
class DemoWorkoutSeeder extends Seeder
{
    /**
     * Three rotating full-body sessions (by exercise name), each: 2 supersets
     * of 3 + a Presă block of 2. Base weight + per-week increment per slot.
     */
    protected array $sessions = [
        'A' => [
            ['Superset 1', BlockType::Superset, 3, [
                ['Flexii cu haltera', 20, 2.5],
                ['Extensii la scripete', 25, 2.5],
                ['Genuflexiuni', 40, 5],
            ]],
            ['Superset 2', BlockType::Superset, 3, [
                ['Flexii cu gantere', 10, 1],
                ['Împins la piept cu haltera', 40, 2.5],
                ['Ramat cu haltera', 35, 2.5],
            ]],
            ['Presă', BlockType::Abs, 4, [
                ['Crunch-uri', 0, 0],
                ['Plank', 0, 0],
            ]],
        ],
        'B' => [
            ['Superset 1', BlockType::Superset, 4, [
                ['Flexii ciocan', 12, 1],
                ['Dips la paralele', 0, 0],
                ['Presă pentru picioare', 80, 5],
            ]],
            ['Superset 2', BlockType::Superset, 3, [
                ['Împins deasupra capului cu haltera', 30, 2.5],
                ['Împins înclinat cu gantere', 18, 1],
                ['Tracțiuni la helcometru', 45, 2.5],
            ]],
            ['Presă', BlockType::Abs, 4, [
                ['Ridicări de picioare atârnat', 0, 0],
                ['Răsuciri rusești', 0, 0],
            ]],
        ],
        'C' => [
            ['Superset 1', BlockType::Superset, 3, [
                ['Flexii la scripete', 22, 2.5],
                ['Împins îngust cu haltera', 30, 2.5],
                ['Fandări cu gantere', 14, 1],
            ]],
            ['Superset 2', BlockType::Superset, 3, [
                ['Ridicări laterale', 8, 1],
                ['Fluturări cu gantere', 12, 1],
                ['Ramat cu gantera', 20, 1],
            ]],
            ['Presă', BlockType::Abs, 4, [
                ['Crunch la scripete', 25, 2.5],
                ['Plank', 0, 0],
            ]],
        ],
    ];

    public function run(): void
    {
        $prService = app(PersonalRecordService::class);
        $users = User::whereIn('name', ['Stefan', 'Nicoleta'])->get();

        if ($users->isEmpty()) {
            $this->command?->warn('No seeded users found — run DatabaseSeeder first.');

            return;
        }

        $rotation = ['A', 'B', 'C'];

        foreach ($users as $userIndex => $user) {
            // Nicoleta trains a bit lighter; give each user a strength factor.
            $factor = $user->name === 'Nicoleta' ? 0.6 : 1.0;
            $sessionIndex = 0;

            // 6 weeks, 3 sessions/week (Mon/Wed/Fri).
            for ($week = 5; $week >= 0; $week--) {
                foreach ([1, 3, 5] as $dow) {
                    $date = Carbon::now()->startOfWeek()->subWeeks($week)->addDays($dow - 1);
                    if ($date->isFuture()) {
                        continue;
                    }

                    $key = $rotation[$sessionIndex % 3];
                    $weekNo = 5 - $week; // 0..5, used for progression
                    $this->createSession($user, $date, $this->sessions[$key], $weekNo, $factor, $userIndex, $prService);
                    $sessionIndex++;
                }
            }
        }

        $this->command?->info('Demo history seeded for '.$users->pluck('name')->implode(', ').'.');
    }

    protected function createSession(User $user, Carbon $date, array $blocks, int $weekNo, float $factor, int $seed, PersonalRecordService $prService): void
    {
        $workout = Workout::create([
            'user_id' => $user->id,
            'date' => $date->toDateString(),
            'started_at' => $date->copy()->setTime(18, 0),
            'finished_at' => $date->copy()->setTime(19, 5),
            'status' => WorkoutStatus::Completed,
            'feeling' => random_int(3, 5),
            'energy' => random_int(3, 5),
            'body_weight_kg' => round(($factor < 1 ? 62 : 82) - $weekNo * 0.2 + (mt_rand(-3, 3) / 10), 1),
        ]);

        foreach ($blocks as $position => [$label, $type, $rounds, $slots]) {
            $block = $workout->blocks()->create([
                'type' => $type,
                'label' => $label,
                'position' => $position,
                'planned_rounds' => $rounds,
                'rest_seconds' => $type === BlockType::Abs ? 60 : 90,
            ]);

            foreach ($slots as $slotPos => [$exName, $baseWeight, $weekInc]) {
                $exercise = Exercise::where('name', $exName)->first();
                if (! $exercise) {
                    continue;
                }

                $we = $block->exercises()->create([
                    'exercise_id' => $exercise->id,
                    'position' => $slotPos,
                ]);

                $weight = $baseWeight > 0 ? round(($baseWeight + $weekNo * $weekInc) * $factor, 1) : null;
                $isTime = $exercise->measurement->value === 'time';

                for ($r = 1; $r <= $rounds; $r++) {
                    $we->sets()->create([
                        'set_number' => $r,
                        'reps' => $isTime ? null : random_int(9, 12),
                        'weight_kg' => $weight,
                        'duration_seconds' => $isTime ? 30 + $weekNo * 5 : null,
                        'rpe' => random_int(6, 9),
                        'is_warmup' => false,
                        'completed' => true,
                    ]);
                }
            }
        }

        $workout->load('blocks.exercises.sets');
        $prService->recomputeForWorkout($workout);
    }
}
