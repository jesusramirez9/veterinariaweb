<?php

namespace App\Enums;

enum EstadoPedido: string
{
    case Recibido = 'recibido';
    case Preparando = 'preparando';
    case Despachado = 'despachado'; // en camino o listo para recoger
    case Entregado = 'entregado';

    public function label(bool $delivery = false): string
    {
        return match ($this) {
            self::Recibido => 'Recibido',
            self::Preparando => 'Preparando',
            self::Despachado => $delivery ? 'En camino' : 'Listo para recoger',
            self::Entregado => 'Entregado',
        };
    }

    public function paso(): int
    {
        return match ($this) {
            self::Recibido => 0,
            self::Preparando => 1,
            self::Despachado => 2,
            self::Entregado => 3,
        };
    }

    public function siguiente(): self
    {
        return self::cases()[min($this->paso() + 1, 3)];
    }
}
