<?php

namespace App\Support;

use App\Enums\EstadoSunat;

final readonly class RespuestaSunat
{
    public function __construct(
        public EstadoSunat $estado,
        public string $mensaje,
        public ?string $cdr = null,
    ) {}
}
