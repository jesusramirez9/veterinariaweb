<?php

namespace App\Contracts;

use App\Models\Cita;

/**
 * Salas de videollamada para teleconsultas.
 * TODO: implementación real con Daily o Twilio Video.
 */
interface VideoLlamada
{
    /** URL de la sala para el cliente. */
    public function sala(Cita $cita): string;
}
