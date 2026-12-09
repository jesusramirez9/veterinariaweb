<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gasto extends Model
{
    /** Comprobantes de compra que van al Registro de Compras (tabla 10 SUNAT) */
    public const COMPROBANTES = [
        '01' => 'Factura',
        '14' => 'Recibo de servicios públicos',
    ];

    protected $table = 'gastos';

    protected $guarded = [];

    protected $casts = ['vence_en' => 'date', 'emitido_en' => 'date', 'pagado_at' => 'datetime', 'monto' => 'decimal:2'];

    public function tieneComprobante(): bool
    {
        return isset(self::COMPROBANTES[(string) $this->comprobante_tipo]) && $this->proveedor_ruc && $this->numero;
    }

    /** Base imponible: el monto registrado incluye IGV. */
    public function base(): float
    {
        return round((float) $this->monto / (1 + (float) config('clinica.igv')), 2);
    }

    public function igv(): float
    {
        return round((float) $this->monto - $this->base(), 2);
    }
}
