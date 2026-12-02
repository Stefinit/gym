<?php

namespace App\Filament\Resources\WorkoutTemplates;

use App\Filament\Resources\WorkoutTemplates\Pages\CreateWorkoutTemplate;
use App\Filament\Resources\WorkoutTemplates\Pages\EditWorkoutTemplate;
use App\Filament\Resources\WorkoutTemplates\Pages\ListWorkoutTemplates;
use App\Filament\Resources\WorkoutTemplates\Schemas\WorkoutTemplateForm;
use App\Models\WorkoutTemplate;
use BackedEnum;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WorkoutTemplateResource extends Resource
{
    protected static ?string $model = WorkoutTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('nav.antrenament');
    }

    public static function getNavigationLabel(): string
    {
        return __('app.templates');
    }

    public static function getModelLabel(): string
    {
        return __('app.template');
    }

    public static function getPluralModelLabel(): string
    {
        return __('app.templates');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return WorkoutTemplateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('app.name'))->searchable()->sortable()->weight('bold'),
                TextColumn::make('blocks_count')->counts('blocks')->label(__('app.blocks'))->badge(),
                TextColumn::make('created_at')->date('d.m.Y')->label('Creat')->toggleable(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkoutTemplates::route('/'),
            'create' => CreateWorkoutTemplate::route('/create'),
            'edit' => EditWorkoutTemplate::route('/{record}/edit'),
        ];
    }
}
