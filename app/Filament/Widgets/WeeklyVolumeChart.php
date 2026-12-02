<?php

namespace App\Filament\Widgets;

use App\Models\MuscleGroup;
use App\Services\TrainingAnalyzer;
use Filament\Widgets\ChartWidget;

class WeeklyVolumeChart extends ChartWidget
{
    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    public function getHeading(): ?string
    {
        return __('app.weekly_volume_by_group');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $data = app(TrainingAnalyzer::class)->weeklyVolumeByGroup(auth()->user(), 8);

        if ($data === []) {
            return ['datasets' => [], 'labels' => []];
        }

        $weeks = array_keys($data);
        $groups = MuscleGroup::orderBy('sort_order')->get();

        $datasets = [];
        foreach ($groups as $group) {
            $series = [];
            $hasData = false;
            foreach ($weeks as $week) {
                $value = round($data[$week][$group->name] ?? 0);
                $series[] = $value;
                $hasData = $hasData || $value > 0;
            }
            if ($hasData) {
                $datasets[] = [
                    'label' => $group->name,
                    'data' => $series,
                    'backgroundColor' => $group->color,
                    'stack' => 'volume',
                ];
            }
        }

        return ['datasets' => $datasets, 'labels' => $weeks];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'x' => ['stacked' => true],
                'y' => ['stacked' => true],
            ],
        ];
    }
}
