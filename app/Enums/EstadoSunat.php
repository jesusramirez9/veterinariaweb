<?php

namespace App\Enums;

enum EstadoSunat: string
{
    case Pendiente = 'pendiente';
    case Aceptado = 'aceptado';
    case Rechazado = 'rechazado';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pendiente => 'warn',
            self::Aceptado => 'ok',
            self::Rechazado => 'bad',
        };
    }
}
