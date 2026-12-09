<?php

namespace App\Services\Fake;

use App\Contracts\FacturacionElectronica;
use App\Enums\EstadoSunat;
use App\Models\Comprobante;
use App\Support\RespuestaSunat;

/**
 * Simula el OSE: acepta todo comprobante con XML y devuelve un CDR de ejemplo.
 */
class FakeFacturacionElectronica implements FacturacionElectronica
{
    public function enviar(Comprobante $comprobante): RespuestaSunat
    {
        if (! $comprobante->xml) {
            return new RespuestaSunat(EstadoSunat::Rechazado, 'El comprobante no tiene XML firmado.');
        }

        $folio = $comprobante->folio();
        $cdr = <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <ar:ApplicationResponse xmlns:ar="urn:oasis:names:specification:ubl:schema:xsd:ApplicationResponse-2" xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
          <cbc:ResponseDate>{$this->hoy()}</cbc:ResponseDate>
          <cbc:ResponseCode>0</cbc:ResponseCode>
          <cbc:Description>La {$comprobante->tipoLabel()} numero {$folio}, ha sido aceptada (SIMULADO)</cbc:Description>
        </ar:ApplicationResponse>
        XML;

        return new RespuestaSunat(EstadoSunat::Aceptado, "La {$comprobante->tipoLabel()} {$folio} ha sido aceptada.", $cdr);
    }

    private function hoy(): string
    {
        return now()->toDateString();
    }
}
