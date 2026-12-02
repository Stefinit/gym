<?php

namespace App\Filament\Resources\Exercises\Tables;

use App\Enums\Equipment;
use App\Enums\Measurement;
use App\Models\MuscleGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ExercisesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                ImageColumn::make('image')
                    ->label('')
                    ->getStateUsing(fn ($record) => $record->image_path ? route('exercise.image', $record) : null)
                    ->square()
                    ->size(44),
                TextColumn::make('name')
                    ->label(__('app.name'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('muscleGroup.name')
                    ->label(__('app.muscle_group'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('equipment')
                    ->label(__('app.equipment'))
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('muscle_group_id')
                    ->label(__('app.muscle_group'))
                    ->options(fn () => MuscleGroup::orderBy('sort_order')->pluck('name', 'id'))
                    ->searchable(),
                SelectFilter::make('equipment')
                    ->label(__('app.equipment'))
                    ->options(Equipment::class),
                SelectFilter::make('measurement')
                    ->label(__('app.measurement'))
                    ->options(Measurement::class),
                TernaryFilter::make('is_active')
                    ->label(__('app.is_active'))
                    ->default(true),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
