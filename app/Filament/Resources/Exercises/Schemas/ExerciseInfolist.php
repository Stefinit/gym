<?php

namespace App\Filament\Resources\Exercises\Schemas;

use App\Services\TrainingAnalyzer;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ExerciseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(3)
                    ->components([
                        TextEntry::make('muscleGroup.name')->label(__('app.muscle_group'))->badge(),
                        TextEntry::make('equipment')->label(__('app.equipment'))->badge(),
                        TextEntry::make('measurement')->label(__('app.measurement'))->badge(),
                        TextEntry::make('weight_increment_kg')->label(__('app.weight_increment'))->suffix(' kg'),
                        IconEntry::make('is_unilateral')->label(__('app.is_unilateral'))->boolean(),
                        IconEntry::make('is_active')->label(__('app.is_active'))->boolean(),
                        TextEntry::make('description')->label(__('app.description'))->columnSpanFull()->placeholder('—'),
                        TextEntry::make('notes')->label(__('app.notes'))->columnSpanFull()->placeholder('—'),
                        TextEntry::make('video_url')->label(__('app.video_url'))->url(fn ($state) => $state)->openUrlInNewTab()->placeholder('—'),
                    ]),
                Section::make(__('app.technique'))
                    ->icon('heroicon-o-sparkles')
                    ->visible(fn ($record) => filled($record->technique) || filled($record->technique_svg) || filled($record->image_path))
                    ->components([
                        ViewEntry::make('technique_view')
                            ->hiddenLabel()
                            ->view('filament.infolists.exercise-technique')
                            ->state(fn ($record) => [
                                'image' => $record->image_path ? route('exercise.image', $record) : null,
                                'svg' => $record->techniqueSvgSafe(),
                                'cues' => $record->technique,
                                'generated_at' => $record->technique_generated_at,
                            ]),
                    ]),
                Section::make(__('app.latest_prs'))
                    ->components([
                        ViewEntry::make('stats')
                            ->view('filament.infolists.exercise-stats')
                            ->state(fn ($record) => [
                                'prs' => $record->personalRecords()
                                    ->where('user_id', auth()->id())
                                    ->get(),
                                'history' => app(TrainingAnalyzer::class)
                                    ->exerciseHistory(auth()->user(), $record, 5),
                            ]),
                    ]),
            ]);
    }
}
