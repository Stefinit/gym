<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Ai\GymCoach;
use Illuminate\Console\Command;

class SendWeeklyReports extends Command
{
    protected $signature = 'ai:weekly-report';

    protected $description = 'Queue a weekly AI training report for every user (Sunday evening).';

    public function handle(GymCoach $coach): int
    {
        if (! $coach->enabled()) {
            $this->warn('Anthropic API key not configured — skipping weekly reports.');

            return self::SUCCESS;
        }

        User::query()->each(function (User $user) use ($coach) {
            $coach->requestWeeklyReport($user);
            $this->info("Weekly report queued for {$user->name}.");
        });

        return self::SUCCESS;
    }
}
