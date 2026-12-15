<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Moderasi, sinkron pembayaran, dan artikel pilihan otomatis tiap 5 menit.
Schedule::command('lettersgo:sweep')->everyFiveMinutes()->withoutOverlapping();
