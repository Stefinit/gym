<?php

namespace App\Jobs;

use App\Models\AiRecommendation;
use App\Services\Ai\GymCoach;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateAiRecommendation implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(public int $recommendationId) {}

    public function handle(GymCoach $coach): void
    {
        $rec = AiRecommendation::find($this->recommendationId);

        if (! $rec) {
            return;
        }

        $coach->generate($rec);
    }
}
