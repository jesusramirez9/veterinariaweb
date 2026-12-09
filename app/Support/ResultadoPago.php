<?php

namespace App\Support;

final readonly class ResultadoPago
{
    public function __construct(
        public bool $aprobado,
        public ?string $referencia = null,
        public string $mensaje = '',
    ) {}
}
