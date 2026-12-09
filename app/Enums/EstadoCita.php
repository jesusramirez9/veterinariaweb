<?php

namespace App\Enums;

enum EstadoCita: string
{
    case Pendiente = 'pendiente';     // solicitada desde el portal
    case Programada = 'programada';
    case EnEspera = 'en_espera';
    case EnConsulta = 'en_consulta';
    case Atendida = 'atendida';
    case Cancelada = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Por confirmar',
            self::Programada => 'Programada',
            self::EnEspera => 'En espera',
            self::EnConsulta => 'En consulta',
            self::Atendida => 'Atendida',
            self::Cancelada => 'Cancelada',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pendiente, self::EnEspera => 'warn',
            self::EnConsulta => 'info',
            self::Atendida => 'ok',
            default => 'mute',
        };
    }

    public function siguiente(): self
    {
        return match ($this) {
            self::Programada => self::EnEspera,
            self::EnEspera => self::EnConsulta,
            self::EnConsulta => self::Atendida,
            self::Atendida => self::Programada,
            default => $this,
        };
    }

    public function activa(): bool
    {
        return in_array($this, [self::Pendiente, self::Programada], true);
    }
}
