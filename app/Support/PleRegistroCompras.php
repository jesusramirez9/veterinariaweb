<?php

namespace App\Support;

use App\Models\Gasto;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Registro de Compras electrónico, formato PLE 8.1 (texto separado por «|», un comprobante por línea).
 * Solo entran los gastos con comprobante de compra (factura o recibo de servicios públicos).
 * Validar el archivo con el programa PLE de SUNAT antes de presentarlo; si la empresa ya
 * está obligada al SIRE, el contador usa la propuesta del SIRE en lugar de este archivo.
 */
class PleRegistroCompras
{
    /**
     * LE + RUC + AAAA + MM + 00 + 080100 (libro 8.1) + 00 + 1 (operativa) + contenido 1|0 + 1 (soles) + 1.
     */
    public static function nombreArchivo(CarbonInterface $periodo, bool $conDatos): string
    {
        return 'LE'.config('clinica.empresa.ruc').$periodo->format('Y').$periodo->format('m').'00'.'080100'.'00'.'1'.($conDatos ? '1' : '0').'1'.'1'.'.txt';
    }

    /**
     * @param  Collection<int, Gasto>  $gastos
     */
    public static function generar(Collection $gastos, CarbonInterface $periodo): string
    {
        $lineas = [];
        $n = 0;
        foreach ($gastos->filter->tieneComprobante()->sortBy(fn (Gasto $g) => $g->emitido_en->timestamp ?? 0)->values() as $g) {
            $n++;
            $emitido = $g->emitido_en ?? $g->vence_en;
            $campos = [
                $periodo->format('Ym').'00',                 // 1 periodo
                (string) $g->id,                             // 2 CUO
                'M'.str_pad((string) $n, 4, '0', STR_PAD_LEFT), // 3 correlativo del asiento
                $emitido->format('d/m/Y'),                   // 4 fecha de emisión
                $g->vence_en->format('d/m/Y'),               // 5 fecha de vencimiento o pago
                $g->comprobante_tipo,                        // 6 tipo de comprobante
                strtoupper((string) $g->serie),              // 7 serie
                '',                                          // 8 año de la DUA
                ltrim((string) $g->numero, '0') ?: '0',      // 9 número
                '',                                          // 10 operaciones diarias sin crédito fiscal
                '6',                                         // 11 tipo de documento del proveedor (RUC)
                $g->proveedor_ruc,                           // 12 número de documento
                str_replace('|', ' ', $g->proveedor),        // 13 razón social
                self::monto($g->base()),                     // 14 base imponible gravada
                self::monto($g->igv()),                      // 15 IGV
                '0.00', '0.00', '0.00', '0.00',              // 16–19 otras bases e IGV
                '0.00',                                      // 20 adquisiciones no gravadas
                '0.00',                                      // 21 ISC
                '0.00',                                      // 22 ICBPER
                '0.00',                                      // 23 otros tributos y cargos
                self::monto((float) $g->monto),              // 24 importe total
                'PEN',                                       // 25 moneda
                '1.000',                                     // 26 tipo de cambio
                '', '', '', '', '',                          // 27–31 comprobante que se modifica
                '', '',                                      // 32–33 detracción
                '',                                          // 34 marca de retención
                '',                                          // 35 clasificación de bienes y servicios
                '',                                          // 36 identificación del contrato
                '', '', '', '',                              // 37–40 inconsistencias
                '',                                          // 41 indicador de medios de pago
                '1',                                         // 42 estado: anotado en el periodo
            ];
            $lineas[] = implode('|', $campos).'|';
        }

        return $lineas === [] ? '' : implode("\r\n", $lineas)."\r\n";
    }

    private static function monto(float $v): string
    {
        return number_format($v, 2, '.', '');
    }
}
