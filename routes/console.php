<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Envoi automatique du rapport chaque 5 du mois à 08:00 (fuseau Africa/Porto-Novo)
Schedule::command('attendance:send-monthly-reports')
    ->monthlyOn(5, '08:00')
    ->timezone(config('app.timezone', 'Africa/Porto-Novo'));
