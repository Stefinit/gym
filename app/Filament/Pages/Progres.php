<?php

namespace App\Filament\Pages;

use App\Models\Exercise;
use App\Models\PersonalRecord;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class Progres extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.progres';

    public ?int $exerciseId = null;

    public static function getNavigationGroup(): ?string
    {
        return __('nav.progres');
    }

    public static function getNavigationLabel(): string
    {
        return __('nav.progres');
    }

    public function getTitle(): string
    {
        return __('nav.progres');
    }

    public function mount(): void
    {
        $this->exerciseId = Exercise::active()->orderBy('name')->value('id');
    }

    public function exerciseOptions(): Collection
    {
        return Exercise::active()->orderBy('name')->pluck('name', 'id');
    }

    public function selectedExercise(): ?Exercise
    {
        return $this->exerciseId ? Exercise::find($this->exerciseId) : null;
    }

    public function personalRecords(): Collection
    {
        return PersonalRecord::query()
            ->where('user_id', auth()->id())
            ->with('exercise')
            ->get()
            ->sortBy(fn ($pr) => $pr->exercise?->name)
            ->values();
    }
}
