<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Measurement: string implements HasLabel
{
    case WeightReps = 'weight_reps';
    case RepsOnly = 'reps_only';
    case Time = 'time';

    public function getLabel(): string
    {
        return match ($this) {
            self::WeightReps => 'Greutate + repetări',
            self::RepsOnly => 'Doar repetări',
            self::Time => 'Timp',
        };
    }

    public function tracksWeight(): bool
    {
        return $this === self::WeightReps;
    }

    public function tracksReps(): bool
    {
        return $this !== self::Time;
    }

    public function tracksTime(): bool
    {
        return $this === self::Time;
    }
}
