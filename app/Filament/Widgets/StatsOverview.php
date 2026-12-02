<?php

namespace App\Filament\Widgets;

use App\Models\Workout;
use App\Services\TrainingAnalyzer;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $user = auth()->user();
        $analyzer = app(TrainingAnalyzer::class);

        $weekStart = CarbonImmutable::now()->startOfWeek();
        $lastWeekStart = $weekStart->subWeek();
        $monthStart = CarbonImmutable::now()->startOfMonth();

        $thisWeek = Workout::where('user_id', $user->id)->where('status', 'completed')
            ->whereBetween('date', [$weekStart->toDateString(), $weekStart->endOfWeek()->toDateString()])->count();

        $thisMonth = Workout::where('user_id', $user->id)->where('status', 'completed')
            ->where('date', '>=', $monthStart->toDateString())->count();

        $volumeThisWeek = $analyzer->weeklyVolume($user, $weekStart);
        $volumeLastWeek = $analyzer->weeklyVolume($user, $lastWeekStart);

        $diff = $volumeLastWeek > 0
            ? round(($volumeThisWeek - $volumeLastWeek) / $volumeLastWeek * 100)
            : null;

        $streak = $analyzer->currentStreak($user);

        return [
            Stat::make(__('app.this_week'), $thisWeek.' / '.$thisMonth)
                ->description(__('app.this_month'))
                ->color('primary'),

            Stat::make(__('app.streak'), $streak)
                ->description($streak > 0 ? '🔥' : '—')
                ->color($streak >= 2 ? 'success' : 'gray'),

            Stat::make(__('app.volume_vs_last_week'), number_format($volumeThisWeek, 0, '.', ' ').' kg')
                ->description($diff === null ? '—' : ($diff >= 0 ? "▲ {$diff}%" : "▼ {$diff}%"))
                ->color($diff === null ? 'gray' : ($diff >= 0 ? 'success' : 'danger')),
        ];
    }
}
