<?php

namespace App\Services\Fake;

use App\Contracts\FirmaDigital;
use App\Models\User;

/**
 * Firma simulada: HMAC del contenido con la clave de la aplicación. No tiene validez legal.
 */
class FakeFirmaDigital implements FirmaDigital
{
    public function firmar(string $contenido, User $firmante): string
    {
        return hash_hmac('sha256', $firmante->id.'|'.$contenido, (string) config('app.key'));
    }
}
