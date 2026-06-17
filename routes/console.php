<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment('Inspirational quote');
})->purpose('Display an inspirational quote');

// Auto cancel expired orders setiap 5 menit
Schedule::command('orders:cancel-expired')->everyFiveMinutes();
Schedule::command('jasa:cleanup-files')->dailyAt('02:00');