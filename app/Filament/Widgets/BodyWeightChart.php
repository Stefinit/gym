<?php

namespace App\Filament\Widgets;

use App\Models\Workout;
use Filament\Widgets\ChartWidget;

class BodyWeightChart extends ChartWidget
{
    protected ?string $pollingInterval = null;

    public function getHeading(): ?string
    {
        return __('app.body_weight');
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $rows = Workout::query()
            ->where('user_id', auth()->id())
            ->whereNotNull('body_weight_kg')
            ->orderBy('date')
            ->get(['date', 'body_weight_kg']);

        if ($rows->isEmpty()) {
            return ['datasets' => [], 'labels' => []];
        }

        return [
            'datasets' => [[
                'label' => __('app.body_weight'),
                'data' => $rows->map(fn ($r) => (float) $r->body_weight_kg)->all(),
                'borderColor' => '#10b981',
                'backgroundColor' => 'rgba(16, 185, 129, 0.12)',
                'tension' => 0.3,
                'fill' => true,
            ]],
            'labels' => $rows->map(fn ($r) => $r->date->format('d.m'))->all(),
        ];
    }
}
