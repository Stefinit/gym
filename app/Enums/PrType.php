<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PrType: string implements HasLabel
{
    case MaxWeight = 'max_weight';
    case MaxReps = 'max_reps';
    case Est1Rm = 'est_1rm';
    case MaxVolume = 'max_volume';

    public function getLabel(): string
    {
        return match ($this) {
            self::MaxWeight => 'Greutate maximă',
            self::MaxReps => 'Repetări maxime',
            self::Est1Rm => '1RM estimat',
            self::MaxVolume => 'Volum maxim',
        };
    }

    public function unit(): string
    {
        return match ($this) {
            self::MaxWeight, self::Est1Rm, self::MaxVolume => 'kg',
            self::MaxReps => 'rep',
        };
    }
}
