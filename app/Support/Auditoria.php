<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Registro de auditoría (spatie/laravel-activitylog). El nombre del log es el módulo:
 * Clínica, Recetas, Inventario, Caja, Agenda, Ventas…
 */
class Auditoria
{
    public static function registrar(string $modulo, string $accion, ?Model $sujeto = null): void
    {
        $log = activity($modulo)->causedBy(auth()->user());

        if ($sujeto) {
            $log->performedOn($sujeto);
        }

        $log->log($accion);
    }
}
