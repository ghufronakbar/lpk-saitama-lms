<?php

use Illuminate\Support\Facades\Schedule;

/*
 * cPanel has no Supervisor, so the scheduler (one cron entry running
 * `schedule:run` every minute, see docs/05-deploy-cpanel.md) also drains
 * the database queue. Each run stops when the queue is empty or after
 * 50 seconds, so runs never pile up.
 */
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

/*
 * Demo installation only (K-098): rebuild the demo data every night so the
 * dates stay relative to today. Off unless LMS_DEMO_AUTO_RESET=true, and the
 * command itself refuses to run in production.
 */
Schedule::command('lms:demo-reset --force')
    ->dailyAt('02:00')
    ->when(fn () => (bool) config('lms.demo_auto_reset'))
    ->withoutOverlapping();
