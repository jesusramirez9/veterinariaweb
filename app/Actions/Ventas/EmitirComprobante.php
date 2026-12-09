<?php

namespace App\Actions\Ventas;

use App\Jobs\EnviarComprobanteSunat;
use App\Models\Comprobante;
use App\Support\XmlComprobante;

/**
 * Emite una boleta (B001) o factura (F001) con su XML y la envía a SUNAT en cola.
 * Llamar dentro de una transacción.
 */
class EmitirComprobante
{
    /**
     * @param  list<array{0: string, 1: int, 2: float}>  $items  [descripción, cantidad, precio unitario con IGV]
     * @param  array<string, int|null>  $relaciones  user_id, factura_id, pedido_id, suscripcion_id
     */
    public function __invoke(string $clienteNombre, string $documento, string $concepto, array $items, array $relaciones = [], ?string $ruc = null, ?string $razonSocial = null): Comprobante
    {
        $esFactura = (bool) $ruc;
        $serie = $esFactura ? 'F001' : 'B001';
        $numero = (int) Comprobante::where('serie', $serie)->lockForUpdate()->max('numero') + 1;

        $total = round(array_sum(array_map(fn ($i) => $i[1] * $i[2], $items)), 2);
        $subtotal = round($total / (1 + config('clinica.igv')), 2);

        $c = Comprobante::create([
            ...$relaciones,
            'tipo' => $esFactura ? 'factura' : 'boleta',
            'serie' => $serie,
            'numero' => $numero,
            'cliente_nombre' => $esFactura ? (string) $razonSocial : $clienteNombre,
            'cliente_documento' => $esFactura ? 'RUC '.$ruc : 'DNI '.$documento,
            'concepto' => $concepto,
            'subtotal' => $subtotal,
            'igv' => $total - $subtotal,
            'total' => $total,
        ]);

        foreach ($items as [$descripcion, $cantidad, $precio]) {
            $c->items()->create(['descripcion' => $descripcion, 'cantidad' => $cantidad, 'precio_unitario' => $precio, 'total' => round($cantidad * $precio, 2)]);
        }

        $c->load('items');
        $c->update(['xml' => XmlComprobante::generar($c)]);

        EnviarComprobanteSunat::dispatch($c);

        return $c;
    }
}
