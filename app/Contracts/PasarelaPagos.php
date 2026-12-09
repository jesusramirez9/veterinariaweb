<?php

namespace App\Contracts;

use App\Support\ResultadoPago;

/**
 * Cobros en línea: tarjeta (Niubiz / Izipay) y billeteras (Yape / Plin).
 * TODO: implementación real. Los datos de tarjeta se tokenizan en el navegador con el
 * SDK de la pasarela; este servidor solo recibe el token, nunca el número de tarjeta.
 */
interface PasarelaPagos
{
    public function cobrar(float $monto, string $metodo, string $concepto, ?string $token = null): ResultadoPago;
}
