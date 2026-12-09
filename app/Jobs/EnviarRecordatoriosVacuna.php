<?php

namespace App\Jobs;

use App\Models\Ajuste;
use App\Models\Vacuna;
use App\Notifications\RecordatorioVacuna;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Diario: avisa a los dueños 7 días antes del refuerzo de cada vacuna (Configuración → Vacunas próximas).
 */
class EnviarRecordatoriosVacuna implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $activo = ((array) Ajuste::valor('recordatorios', []))['vacunas'] ?? config('clinica.recordatorios.vacunas')[2];
        if (! $activo) {
            return;
        }

        Vacuna::with('mascota.user')
            ->whereDate('refuerzo_en', today()->addDays(7))
            ->whereNull('recordatorio_enviado_en')
            ->whereHas('mascota')
            ->each(function (Vacuna $v) {
                $v->mascota->user->notify(new RecordatorioVacuna($v));
                $v->update(['recordatorio_enviado_en' => today()]);
            });
    }
}
