<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AiType: string implements HasLabel
{
    case NextWorkout = 'next_workout';
    case PostWorkoutReview = 'post_workout_review';
    case Progression = 'progression';
    case WeeklyReport = 'weekly_report';
    case Chat = 'chat';

    public function getLabel(): string
    {
        return match ($this) {
            self::NextWorkout => 'Recomandare antrenament',
            self::PostWorkoutReview => 'Analiză după antrenament',
            self::Progression => 'Progresie greutate',
            self::WeeklyReport => 'Raport săptămânal',
            self::Chat => 'Întrebare antrenor',
        };
    }
}
