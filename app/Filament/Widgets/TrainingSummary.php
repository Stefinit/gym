<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\AntrenamentActiv;
use App\Models\AiRecommendation;
use App\Models\PersonalRecord;
use App\Models\User;
use App\Models\Workout;
use App\Services\TrainingAnalyzer;
use App\Services\WorkoutService;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

class TrainingSummary extends Widget
{
    protected string $view = 'filament.widgets.training-summary';

    protected int|string|array $columnSpan = 'full';

    public function neglectedGroups(): Collection
    {
        return app(TrainingAnalyzer::class)->neglectedGroups(auth()->user(), 7);
    }

    public function latestPrs(): Collection
    {
        return PersonalRecord::where('user_id', auth()->id())
            ->with('exercise')
            ->latest('achieved_on')
            ->limit(5)
            ->get();
    }

    public function latestAi(): ?AiRecommendation
    {
        return AiRecommendation::where('user_id', auth()->id())
            ->where('type', 'next_workout')
            ->where('status', 'done')
            ->latest()
            ->first();
    }

    public function startFromAi(): void
    {
        $rec = $this->latestAi();
        if ($rec) {
            app(WorkoutService::class)->createFromAiPlan(auth()->user(), $rec);
            $this->redirect(AntrenamentActiv::getUrl());
        }
    }

    /**
     * @return array<string, array{workouts: int, volume: float}>
     */
    public function comparison(): array
    {
        $weekStart = CarbonImmutable::now()->startOfWeek();
        $analyzer = app(TrainingAnalyzer::class);
        $result = [];

        foreach (User::orderBy('name')->get() as $user) {
            $result[$user->name] = [
                'workouts' => Workout::where('user_id', $user->id)->where('status', 'completed')
                    ->whereBetween('date', [$weekStart->toDateString(), $weekStart->endOfWeek()->toDateString()])
                    ->count(),
                'volume' => $analyzer->weeklyVolume($user, $weekStart),
            ];
        }

        return $result;
    }

    /**
     * Training days in the last ~90 days (for the heatmap).
     *
     * @return array<string, int> [Y-m-d => count]
     */
    public function heatmap(): array
    {
        return Workout::where('user_id', auth()->id())
            ->where('status', 'completed')
            ->where('date', '>=', now()->subDays(90)->toDateString())
            ->get()
            ->groupBy(fn ($w) => $w->date->format('Y-m-d'))
            ->map->count()
            ->all();
    }
}
