<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Equipment: string implements HasLabel
{
    case Barbell = 'barbell';
    case Dumbbell = 'dumbbell';
    case Machine = 'machine';
    case Cable = 'cable';
    case Bodyweight = 'bodyweight';
    case Kettlebell = 'kettlebell';
    case Band = 'band';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Barbell => 'Halteră',
            self::Dumbbell => 'Gantere',
            self::Machine => 'Aparat',
            self::Cable => 'Scripete',
            self::Bodyweight => 'Greutate corporală',
            self::Kettlebell => 'Kettlebell',
            self::Band => 'Bandă elastică',
            self::Other => 'Altele',
        };
    }
}
