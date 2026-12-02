<?php

namespace App\Filament\Resources\Exercises\Schemas;

use App\Enums\Equipment;
use App\Enums\Measurement;
use App\Models\MuscleGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ExerciseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->label(__('app.name'))
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('muscle_group_id')
                            ->label(__('app.muscle_group'))
                            ->relationship('muscleGroup', 'name')
                            ->options(fn () => MuscleGroup::orderBy('sort_order')->pluck('name', 'id'))
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('secondaryMuscleGroups')
                            ->label(__('app.secondary_muscles'))
                            ->relationship('secondaryMuscleGroups', 'name')
                            ->multiple()
                            ->preload(),
                        Select::make('equipment')
                            ->label(__('app.equipment'))
                            ->options(Equipment::class)
                            ->default(Equipment::Other)
                            ->required(),
                        Select::make('measurement')
                            ->label(__('app.measurement'))
                            ->options(Measurement::class)
                            ->default(Measurement::WeightReps)
                            ->required(),
                        TextInput::make('weight_increment_kg')
                            ->label(__('app.weight_increment'))
                            ->numeric()
                            ->default(2.5)
                            ->step(0.25)
                            ->minValue(0.25)
                            ->maxValue(50),
                        Toggle::make('is_unilateral')
                            ->label(__('app.is_unilateral')),
                    ]),
                Section::make()
                    ->columns(1)
                    ->components([
                        FileUpload::make('image_path')
                            ->label(__('app.exercise_image'))
                            ->helperText(__('app.exercise_image_hint'))
                            ->image()
                            ->imageEditor()
                            ->disk('public')
                            ->directory('exercises')
                            ->visibility('public')
                            ->maxSize(5120),
                        TextInput::make('video_url')
                            ->label(__('app.video_url'))
                            ->url()
                            ->maxLength(255),
                        Textarea::make('description')
                            ->label(__('app.description'))
                            ->rows(2),
                        Textarea::make('notes')
                            ->label(__('app.notes'))
                            ->rows(2),
                        Toggle::make('is_active')
                            ->label(__('app.is_active'))
                            ->default(true),
                    ]),
            ]);
    }
}
