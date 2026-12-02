<?php

namespace App\Filament\Resources\MuscleGroups\Schemas;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class MuscleGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('app.name'))
                    ->required()
                    ->maxLength(255),
                ColorPicker::make('color')
                    ->label(__('app.color'))
                    ->required()
                    ->default('#f59e0b'),
                TextInput::make('sort_order')
                    ->label(__('app.sort_order'))
                    ->numeric()
                    ->default(0),
            ]);
    }
}
