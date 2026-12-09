<?php

namespace App\Enums;

enum EstadoHospitalizacion: string
{
    case Estable = 'estable';
    case Critico = 'critico';
    case Observacion = 'observacion';

    public function label(): string
    {
        return match ($this) {
            self::Estable => 'Estable',
            self::Critico => 'Crítico',
            self::Observacion => 'Observación',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Estable => 'ok',
            self::Critico => 'bad',
            self::Observacion => 'warn',
        };
    }
}
