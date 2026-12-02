<?php

namespace App\Filament\Resources\WorkoutTemplates\Schemas;

use App\Enums\BlockType;
use App\Models\Exercise;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WorkoutTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()->components([
                    TextInput::make('name')->label(__('app.name'))->required()->maxLength(255),
                    Textarea::make('notes')->label(__('app.notes'))->rows(2),
                ]),
                Repeater::make('blocks')
                    ->label(__('app.blocks'))
                    ->relationship()
                    ->orderColumn('position')
                    ->defaultItems(0)
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                    ->schema([
                        Select::make('type')
                            ->label('Tip')
                            ->options(BlockType::class)
                            ->default(BlockType::Superset)
                            ->required(),
                        TextInput::make('label')->label('Etichetă')->required()->default('Superset 1'),
                        TextInput::make('planned_rounds')->label(__('app.planned_rounds'))->numeric()->default(3),
                        TextInput::make('rest_seconds')->label(__('app.rest_seconds'))->numeric()->default(90),
                        Repeater::make('exercises')
                            ->label(__('app.exercises'))
                            ->relationship()
                            ->orderColumn('position')
                            ->defaultItems(0)
                            ->schema([
                                Select::make('exercise_id')
                                    ->label(__('app.exercise'))
                                    ->options(fn () => Exercise::active()->orderBy('name')->pluck('name', 'id'))
                                    ->searchable()
                                    ->required(),
                                TextInput::make('target_reps')->label(__('app.target_reps'))->numeric(),
                                TextInput::make('target_weight_kg')->label(__('app.target_weight'))->numeric()->step(0.25),
                            ])
                            ->columns(3),
                    ])
                    ->columns(2),
            ]);
    }
}
