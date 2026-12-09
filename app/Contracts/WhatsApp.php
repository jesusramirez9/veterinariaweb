<?php

namespace App\Contracts;

/**
 * Mensajes por WhatsApp Business API.
 * TODO: implementación real con Meta Cloud API o un BSP (Twilio, 360dialog).
 */
interface WhatsApp
{
    public function enviar(string $telefono, string $mensaje): void;
}
