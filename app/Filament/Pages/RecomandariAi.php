<?php

namespace App\Filament\Pages;

use App\Enums\AiType;
use App\Models\AiRecommendation;
use App\Models\Exercise;
use App\Services\Ai\GymCoach;
use App\Services\WorkoutService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class RecomandariAi extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.recomandari-ai';

    public ?int $pendingNextId = null;

    public ?int $pendingProgressionId = null;

    public static function getNavigationGroup(): ?string
    {
        return __('nav.antrenor_ai');
    }

    public static function getNavigationLabel(): string
    {
        return __('app.next_workout');
    }

    public function getTitle(): string
    {
        return __('nav.antrenor_ai');
    }

    public function enabled(): bool
    {
        return app(GymCoach::class)->enabled();
    }

    public function requestNextWorkout(): void
    {
        if (! $this->enabled()) {
            return;
        }
        $rec = app(GymCoach::class)->requestNextWorkout(auth()->user());
        $this->pendingNextId = $rec->status->value === 'done' ? null : $rec->id;
    }

    public function requestProgression(): void
    {
        if (! $this->enabled()) {
            return;
        }
        $rec = app(GymCoach::class)->requestProgression(auth()->user());
        $this->pendingProgressionId = $rec->status->value === 'done' ? null : $rec->id;
    }

    public function poll(): void
    {
        if ($this->pendingNextId && optional(AiRecommendation::find($this->pendingNextId))->status?->value !== 'pending') {
            $this->pendingNextId = null;
        }
        if ($this->pendingProgressionId && optional(AiRecommendation::find($this->pendingProgressionId))->status?->value !== 'pending') {
            $this->pendingProgressionId = null;
        }
    }

    public function latestNextWorkout(): ?AiRecommendation
    {
        return AiRecommendation::where('user_id', auth()->id())
            ->where('type', AiType::NextWorkout)->where('status', 'done')->latest()->first();
    }

    public function latestProgression(): ?AiRecommendation
    {
        return AiRecommendation::where('user_id', auth()->id())
            ->where('type', AiType::Progression)->where('status', 'done')->latest()->first();
    }

    public function startFromAi(int $recId): void
    {
        $rec = AiRecommendation::where('user_id', auth()->id())->find($recId);
        if ($rec) {
            app(WorkoutService::class)->createFromAiPlan(auth()->user(), $rec);
            Notification::make()->title(__('app.saved'))->success()->send();
            $this->redirect(AntrenamentActiv::getUrl());
        }
    }

    /**
     * Resolve exercise names for a plan's block list.
     *
     * @return array<int, string>
     */
    public function exerciseNames(): array
    {
        return Exercise::pluck('name', 'id')->all();
    }
}
