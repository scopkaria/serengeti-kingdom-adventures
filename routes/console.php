<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Keeps every page's SEO score current (content around a page, such as linked tours, changes too).
Schedule::command('seo:analyze')->dailyAt('03:30')->withoutOverlapping();

// Sends queued emails (newsletter campaigns) in the background; needs the server cron
// "* * * * * php artisan schedule:run".
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping();

// Emails subscribers about scheduled blog posts once their publish date arrives.
Schedule::command('newsletter:announce-posts')->everyFifteenMinutes()->withoutOverlapping();
