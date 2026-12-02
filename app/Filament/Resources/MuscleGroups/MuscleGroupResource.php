<?php

namespace App\Filament\Resources\MuscleGroups;

use App\Filament\Resources\MuscleGroups\Pages\CreateMuscleGroup;
use App\Filament\Resources\MuscleGroups\Pages\EditMuscleGroup;
use App\Filament\Resources\MuscleGroups\Pages\ListMuscleGroups;
use App\Filament\Resources\MuscleGroups\Schemas\MuscleGroupForm;
use App\Filament\Resources\MuscleGroups\Tables\MuscleGroupsTable;
use App\Models\MuscleGroup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MuscleGroupResource extends Resource
{
    protected static ?string $model = MuscleGroup::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('nav.catalog');
    }

    public static function getNavigationLabel(): string
    {
        return __('app.muscle_groups');
    }

    public static function getModelLabel(): string
    {
        return __('app.muscle_group');
    }

    public static function getPluralModelLabel(): string
    {
        return __('app.muscle_groups');
    }

    public static function form(Schema $schema): Schema
    {
        return MuscleGroupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MuscleGroupsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMuscleGroups::route('/'),
            'create' => CreateMuscleGroup::route('/create'),
            'edit' => EditMuscleGroup::route('/{record}/edit'),
        ];
    }
}
