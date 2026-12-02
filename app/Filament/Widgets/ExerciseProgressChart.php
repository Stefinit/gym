<?php

namespace App\Filament\Widgets;

use App\Models\Exercise;
use App\Models\User;
use App\Services\TrainingAnalyzer;
use Filament\Widgets\ChartWidget;

class ExerciseProgressChart extends ChartWidget
{
    public ?Exercise $record = null;

    protected ?string $pollingInterval = null;

    public function getHeading(): ?string
    {
        return $this->record?->measurement?->tracksWeight()
            ? __('app.progression').' — '.$this->record->name
            : $this->record?->name;
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        if (! $this->record) {
            return ['datasets' => [], 'labels' => []];
        }

        /** @var User $user */
        $user = auth()->user();

        $history = app(TrainingAnalyzer::class)
            ->exerciseHistory($user, $this->record, 15)
            ->sortBy('date')
            ->values();

        if ($history->isEmpty()) {
            return ['datasets' => [], 'labels' => []];
        }

        $labels = $history->map(fn ($h) => $h['date']->format('d.m'))->all();

        return [
            'datasets' => [
                [
                    'label' => 'Greutate max (kg)',
                    'data' => $history->map(fn ($h) => $h['best_weight'])->all(),
                    'borderColor' => '#f59e0b',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.15)',
                    'tension' => 0.3,
                    'fill' => true,
                ],
                [
                    'label' => '1RM estimat (kg)',
                    'data' => $history->map(fn ($h) => $h['best_1rm'])->all(),
                    'borderColor' => '#3b82f6',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                    'tension' => 0.3,
                    'fill' => false,
                ],
            ],
            'labels' => $labels,
        ];
    }
}
