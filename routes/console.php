<?php

use App\Jobs\EnviarRecordatoriosVacuna;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Recordatorio de vacunas: 7 días antes del refuerzo (php artisan schedule:work en desarrollo)
Schedule::job(new EnviarRecordatoriosVacuna)->dailyAt('09:00')->timezone('America/Lima');
