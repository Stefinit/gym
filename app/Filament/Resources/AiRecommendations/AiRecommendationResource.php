<?php

namespace App\Filament\Resources\AiRecommendations;

use App\Enums\AiType;
use App\Filament\Resources\AiRecommendations\Pages\ListAiRecommendations;
use App\Filament\Resources\AiRecommendations\Pages\ViewAiRecommendation;
use App\Models\AiRecommendation;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AiRecommendationResource extends Resource
{
    protected static ?string $model = AiRecommendation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 9;

    public static function getNavigationGroup(): ?string
    {
        return __('nav.antrenor_ai');
    }

    public static function getNavigationLabel(): string
    {
        return __('app.ai_history');
    }

    public static function getModelLabel(): string
    {
        return __('app.ai_history');
    }

    public static function getPluralModelLabel(): string
    {
        return __('app.ai_history');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('app.date'))->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('type')->label('Tip')->badge(),
                TextColumn::make('status')->label(__('app.status'))->badge(),
                TextColumn::make('model')->label('Model')->toggleable()->color('gray'),
                TextColumn::make('tokens')
                    ->label(__('app.tokens'))
                    ->state(fn (AiRecommendation $r) => $r->input_tokens.' / '.$r->output_tokens),
                TextColumn::make('cost')
                    ->label(__('app.cost_estimate'))
                    ->state(fn (AiRecommendation $r) => '$'.number_format($r->estimatedCost(), 4)),
            ])
            ->filters([
                SelectFilter::make('type')->label('Tip')->options(AiType::class),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->components([
                TextEntry::make('type')->label('Tip')->badge(),
                TextEntry::make('created_at')->label(__('app.date'))->dateTime('d.m.Y H:i'),
                TextEntry::make('status')->label(__('app.status'))->badge(),
            ]),
            Section::make()->components([
                ViewEntry::make('body')
                    ->view('filament.resources.ai-recommendation-detail')
                    ->state(fn (AiRecommendation $r) => ['rec' => $r]),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAiRecommendations::route('/'),
            'view' => ViewAiRecommendation::route('/{record}'),
        ];
    }
}
