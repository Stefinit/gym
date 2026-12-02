<?php

namespace App\Filament\Resources\Workouts\Tables;

use App\Models\MuscleGroup;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WorkoutsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user', 'blocks.exercises.sets'))
            ->columns([
                TextColumn::make('date')
                    ->label(__('app.date'))
                    ->date('d.m.Y')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Utilizator')
                    ->badge()
                    ->color(fn ($state) => $state === 'Stefan' ? 'info' : 'warning'),
                TextColumn::make('status')
                    ->label(__('app.status'))
                    ->badge(),
                TextColumn::make('blocks_summary')
                    ->label(__('app.blocks'))
                    ->state(fn ($record) => $record->blocks->pluck('label')->implode(' · '))
                    ->limit(40)
                    ->toggleable(),
                TextColumn::make('volume')
                    ->label(__('app.volume'))
                    ->state(fn ($record) => number_format($record->totalVolume(), 0, '.', ' ').' kg'),
                TextColumn::make('duration')
                    ->label(__('app.duration'))
                    ->state(fn ($record) => $record->durationMinutes() ? $record->durationMinutes().' min' : '—')
                    ->toggleable(),
                TextColumn::make('feeling')
                    ->label(__('app.feeling'))
                    ->state(fn ($record) => $record->feeling ? str_repeat('★', $record->feeling) : '—'),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Utilizator')
                    ->options(fn () => User::pluck('name', 'id'))
                    ->default(auth()->id()),
                SelectFilter::make('muscle_group')
                    ->label(__('app.muscle_group'))
                    ->options(fn () => MuscleGroup::orderBy('sort_order')->pluck('name', 'id'))
                    ->query(function (Builder $query, array $data) {
                        if (filled($data['value'] ?? null)) {
                            $query->whereHas('blocks.exercises.exercise',
                                fn ($q) => $q->where('muscle_group_id', $data['value']));
                        }
                    }),
                Filter::make('date_range')
                    ->schema([
                        DatePicker::make('from')->label('De la'),
                        DatePicker::make('until')->label('Până la'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        $query
                            ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('date', '>=', $d))
                            ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('date', '<=', $d));
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                DeleteAction::make()
                    ->visible(fn ($record) => $record->user_id === auth()->id()),
            ]);
    }
}
