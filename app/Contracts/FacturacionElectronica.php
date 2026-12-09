<?php

namespace App\Contracts;

use App\Models\Comprobante;
use App\Support\RespuestaSunat;

/**
 * Envío de comprobantes electrónicos a SUNAT mediante un OSE/PSE.
 * TODO: implementación real con el proveedor OSE/PSE elegido (Nubefact, Efact, etc.).
 */
interface FacturacionElectronica
{
    public function enviar(Comprobante $comprobante): RespuestaSunat;
}
