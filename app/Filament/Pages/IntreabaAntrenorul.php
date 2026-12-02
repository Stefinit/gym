<?php

namespace App\Filament\Pages;

use App\Models\AiRecommendation;
use App\Services\Ai\GymCoach;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class IntreabaAntrenorul extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.intreaba-antrenorul';

    /** @var array<int, array{role: string, content: string}> */
    public array $messages = [];

    public string $question = '';

    public ?int $pendingId = null;

    public static function getNavigationGroup(): ?string
    {
        return __('nav.antrenor_ai');
    }

    public static function getNavigationLabel(): string
    {
        return __('app.ask_coach');
    }

    public function getTitle(): string
    {
        return __('app.ask_coach');
    }

    public function mount(): void
    {
        $this->messages = session('coach_thread', []);
    }

    public function enabled(): bool
    {
        return app(GymCoach::class)->enabled();
    }

    public function send(): void
    {
        $this->validate(['question' => 'required|string|max:1000']);

        if (! $this->enabled()) {
            return;
        }

        $this->messages[] = ['role' => 'user', 'content' => $this->question];

        $rec = app(GymCoach::class)->requestChat(
            auth()->user(),
            $this->question,
            $this->messages,
        );

        $this->pendingId = $rec->id;
        $this->question = '';
        $this->persist();
    }

    public function checkPending(): void
    {
        if (! $this->pendingId) {
            return;
        }

        $rec = AiRecommendation::find($this->pendingId);
        if (! $rec) {
            $this->pendingId = null;

            return;
        }

        if ($rec->status->value === 'done') {
            $this->messages[] = ['role' => 'assistant', 'content' => (string) $rec->response_text];
            $this->pendingId = null;
            $this->persist();
        } elseif ($rec->status->value === 'failed') {
            $this->messages[] = ['role' => 'assistant', 'content' => '⚠️ '.($rec->error ?: 'Eroare.')];
            $this->pendingId = null;
            $this->persist();
        }
    }

    public function clearThread(): void
    {
        $this->messages = [];
        $this->pendingId = null;
        $this->persist();
    }

    protected function persist(): void
    {
        session(['coach_thread' => $this->messages]);
    }
}
