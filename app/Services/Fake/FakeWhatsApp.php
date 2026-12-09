<?php

namespace App\Services\Fake;

use App\Contracts\WhatsApp;
use Illuminate\Support\Facades\Log;

/**
 * Simula WhatsApp Business: deja el mensaje en el log.
 */
class FakeWhatsApp implements WhatsApp
{
    /** @var list<array{telefono: string, mensaje: string}> */
    public array $enviados = [];

    public function enviar(string $telefono, string $mensaje): void
    {
        $this->enviados[] = ['telefono' => $telefono, 'mensaje' => $mensaje];
        Log::info('[WhatsApp simulado] '.$telefono.': '.$mensaje);
    }
}
