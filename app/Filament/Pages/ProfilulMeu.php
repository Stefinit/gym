<?php

namespace App\Filament\Pages;

use App\Enums\Goal;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;

/**
 * @property-read Schema $form
 */
class ProfilulMeu extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUser;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.profilul-meu';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function getNavigationGroup(): ?string
    {
        return __('nav.setari');
    }

    public static function getNavigationLabel(): string
    {
        return __('app.profile');
    }

    public function getTitle(): string
    {
        return __('app.profile');
    }

    public function mount(): void
    {
        $user = auth()->user();

        $this->form->fill([
            'name' => $user->name,
            'email' => $user->email,
            'height_cm' => $user->height_cm,
            'birth_year' => $user->birth_year,
            'goal' => $user->goal?->value,
            'experience_notes' => $user->experience_notes,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('app.profile'))
                    ->columns(2)
                    ->components([
                        TextInput::make('name')->label(__('app.name'))->required(),
                        TextInput::make('email')->label('Email')->email()->required(),
                        TextInput::make('height_cm')->label(__('app.height_cm'))->numeric()->minValue(100)->maxValue(250),
                        TextInput::make('birth_year')->label(__('app.birth_year'))->numeric()->minValue(1930)->maxValue((int) date('Y')),
                        Select::make('goal')->label(__('app.goal'))->options(Goal::class),
                        Textarea::make('experience_notes')->label(__('app.experience_notes'))->rows(3)->columnSpanFull(),
                    ]),
                Section::make(__('app.password'))
                    ->columns(2)
                    ->components([
                        TextInput::make('new_password')
                            ->label(__('app.new_password'))
                            ->password()
                            ->revealable()
                            ->helperText(__('app.leave_blank_password'))
                            ->minLength(6)
                            ->dehydrated(false),
                        TextInput::make('new_password_confirmation')
                            ->label(__('app.new_password_confirmation'))
                            ->password()
                            ->revealable()
                            ->same('new_password')
                            ->dehydrated(false),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $user = auth()->user();

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'height_cm' => $data['height_cm'] ?: null,
            'birth_year' => $data['birth_year'] ?: null,
            'goal' => $data['goal'] ?? null,
            'experience_notes' => $data['experience_notes'] ?: null,
        ]);

        if (filled($this->data['new_password'] ?? null)) {
            $user->password = Hash::make($this->data['new_password']);
        }

        $user->save();

        $this->reset(['data']);
        $this->mount();

        Notification::make()->title(__('app.saved'))->success()->send();
    }
}
