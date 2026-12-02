<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Weekly AI training report, Sunday 19:00 (Europe/Chisinau).
Schedule::command('ai:weekly-report')
    ->sundays()
    ->at('19:00')
    ->timezone('Europe/Chisinau');
