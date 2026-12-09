<?php

namespace App\Enums;

enum EstadoCompra: string
{
    case Enviada = 'enviada';
    case EnCamino = 'en_camino';
    case Recibida = 'recibida';

    public function label(): string
    {
        return match ($this) {
            self::Enviada => 'Enviada',
            self::EnCamino => 'En camino',
            self::Recibida => 'Recibida',
        };
    }
}
