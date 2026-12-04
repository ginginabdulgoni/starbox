<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Storage berisi installer setiap rilis (~450 MB per versi); simpan 5 terakhir.
Schedule::command('app-releases:prune --keep=5')->dailyAt('03:00')->withoutOverlapping();
