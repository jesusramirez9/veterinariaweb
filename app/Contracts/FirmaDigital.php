<?php

namespace App\Contracts;

use App\Models\User;

/**
 * Firma digital de certificados.
 * TODO: implementación real con un certificado digital acreditado (INDECOPI / RENIEC).
 */
interface FirmaDigital
{
    /** Devuelve la firma del contenido. */
    public function firmar(string $contenido, User $firmante): string;
}
