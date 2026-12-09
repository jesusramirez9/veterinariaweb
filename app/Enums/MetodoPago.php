<?php

namespace App\Enums;

enum MetodoPago: string
{
    case Efectivo = 'Efectivo';
    case Tarjeta = 'Tarjeta';
    case Yape = 'Yape';
    case Plin = 'Plin';
    case Transferencia = 'Transferencia';

    /** @return list<string> */
    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
