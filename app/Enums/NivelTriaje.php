<?php

namespace App\Enums;

enum NivelTriaje: int
{
    case Rojo = 0;
    case Amarillo = 1;
    case Verde = 2;

    public function label(): string
    {
        return match ($this) {
            self::Rojo => 'Rojo · inmediato',
            self::Amarillo => 'Amarillo · < 30 min',
            self::Verde => 'Verde · puede esperar',
        };
    }

    public function corto(): string
    {
        return str($this->label())->before(' ·')->toString();
    }

    public function color(): string
    {
        return match ($this) {
            self::Rojo => 'oklch(0.55 0.17 25)',
            self::Amarillo => 'oklch(0.68 0.14 75)',
            self::Verde => 'oklch(0.6 0.12 155)',
        };
    }
}
