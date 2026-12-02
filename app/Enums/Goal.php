<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Goal: string implements HasLabel
{
    case Strength = 'strength';
    case Hypertrophy = 'hypertrophy';
    case Tone = 'tone';
    case General = 'general';

    public function getLabel(): string
    {
        return match ($this) {
            self::Strength => 'Forță',
            self::Hypertrophy => 'Masă musculară',
            self::Tone => 'Tonifiere',
            self::General => 'Formă generală',
        };
    }
}
