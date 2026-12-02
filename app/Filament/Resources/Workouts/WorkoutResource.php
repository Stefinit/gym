<?php

namespace App\Filament\Resources\Workouts;

use App\Filament\Resources\Workouts\Pages\ListWorkouts;
use App\Filament\Resources\Workouts\Pages\ViewWorkout;
use App\Filament\Resources\Workouts\Tables\WorkoutsTable;
use App\Models\Workout;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class WorkoutResource extends Resource
{
    protected static ?string $model = Workout::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('nav.antrenament');
    }

    public static function getNavigationLabel(): string
    {
        return __('app.workouts');
    }

    public static function getModelLabel(): string
    {
        return __('app.workout');
    }

    public static function getPluralModelLabel(): string
    {
        return __('app.workouts');
    }

    public static function table(Table $table): Table
    {
        return WorkoutsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columns(4)
                ->components([
                    TextEntry::make('date')->label(__('app.date'))->date('d.m.Y'),
                    TextEntry::make('user.name')->label('Utilizator')->badge(),
                    TextEntry::make('status')->label(__('app.status'))->badge(),
                    TextEntry::make('volume')
                        ->label(__('app.volume'))
                        ->state(fn (Workout $r) => number_format($r->totalVolume(), 0, '.', ' ').' kg'),
                    TextEntry::make('feeling')->label(__('app.feeling'))
                        ->state(fn (Workout $r) => $r->feeling ? str_repeat('★', $r->feeling) : '—'),
                    TextEntry::make('energy')->label(__('app.energy'))
                        ->state(fn (Workout $r) => $r->energy ? str_repeat('⚡', $r->energy) : '—'),
                    TextEntry::make('body_weight_kg')->label(__('app.body_weight'))->placeholder('—'),
                    TextEntry::make('duration')->label(__('app.duration'))
                        ->state(fn (Workout $r) => $r->durationMinutes() ? $r->durationMinutes().' min' : '—'),
                    TextEntry::make('notes')->label(__('app.notes'))->columnSpanFull()->placeholder('—'),
                ]),
            Section::make(__('app.workout'))
                ->components([
                    ViewEntry::make('session')
                        ->view('filament.resources.workout-detail')
                        ->state(fn (Workout $r) => ['workout' => $r->load('blocks.exercises.exercise.muscleGroup', 'blocks.exercises.sets', 'aiRecommendation')]),
                ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkouts::route('/'),
            'view' => ViewWorkout::route('/{record}'),
        ];
    }
}
