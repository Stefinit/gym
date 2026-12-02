<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum BlockType: string implements HasColor, HasLabel
{
    case Superset = 'superset';
    case Abs = 'abs';
    case Single = 'single';

    public function getLabel(): string
    {
        return match ($this) {
            self::Superset => 'Superset',
            self::Abs => 'Presă (abdomen)',
            self::Single => 'Exercițiu simplu',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Superset => 'primary',
            self::Abs => 'info',
            self::Single => 'gray',
        };
    }
}
