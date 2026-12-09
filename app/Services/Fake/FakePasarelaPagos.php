<?php

namespace App\Services\Fake;

use App\Contracts\PasarelaPagos;
use App\Support\ResultadoPago;
use Illuminate\Support\Str;

/**
 * Simula la pasarela: aprueba todos los cobros con monto positivo.
 */
class FakePasarelaPagos implements PasarelaPagos
{
    public function cobrar(float $monto, string $metodo, string $concepto, ?string $token = null): ResultadoPago
    {
        if ($monto <= 0) {
            return new ResultadoPago(false, null, 'El monto debe ser mayor a cero.');
        }

        return new ResultadoPago(true, 'FAKE-'.Str::upper(Str::random(10)), 'Pago aprobado (simulado).');
    }
}
