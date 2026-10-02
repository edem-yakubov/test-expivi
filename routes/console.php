<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})
    ->purpose('Display an inspiring quote');

// Safety net for storage: removes unreferenced images and stray media files (needs the scheduler running, e.g.
// `artisan schedule:work` locally or a cron entry in production)
Schedule::command('images:prune-orphans')
    ->hourly()
    ->withoutOverlapping();
