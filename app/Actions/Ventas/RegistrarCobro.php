<?php

namespace App\Actions\Ventas;

use App\Models\Caja;
use App\Models\Comprobante;
use App\Models\Pago;
use App\Support\Auditoria;
use Illuminate\Validation\ValidationException;

/**
 * Registra un cobro: pago + comprobante electrónico y, si es presencial, el movimiento en caja.
 * Llamar dentro de una transacción.
 */
class RegistrarCobro
{
    public function __construct(private EmitirComprobante $emitir) {}

    /**
     * @param  list<array{0: string, 1: int, 2: float}>  $items
     * @param  array<string, int|null>  $relaciones
     */
    public function __invoke(
        string $metodo,
        string $clienteNombre,
        string $documento,
        string $concepto,
        array $items,
        array $relaciones = [],
        ?int $sucursalCaja = null,
        ?string $referencia = null,
        ?string $ruc = null,
        ?string $razonSocial = null,
    ): Comprobante {
        $caja = null;
        if ($sucursalCaja !== null) {
            $caja = Caja::abierta($sucursalCaja);
            if (! $caja) {
                throw ValidationException::withMessages(['caja' => 'La caja está cerrada. Ábrela en el módulo Caja para registrar cobros.']);
            }
        }

        $comprobante = ($this->emitir)($clienteNombre, $documento, $concepto, $items, $relaciones, $ruc, $razonSocial);

        Pago::create([
            ...array_intersect_key($relaciones, array_flip(['user_id', 'factura_id', 'pedido_id', 'suscripcion_id'])),
            'comprobante_id' => $comprobante->id,
            'metodo' => $metodo,
            'monto' => $comprobante->total,
            'referencia' => $referencia,
        ]);

        $caja?->movimientos()->create([
            'descripcion' => $comprobante->tipoLabel().' '.$comprobante->folio().' · '.$concepto,
            'metodo' => $metodo,
            'monto' => $comprobante->total,
            'user_id' => auth()->id(),
            'comprobante_id' => $comprobante->id,
        ]);

        Auditoria::registrar($caja ? 'Caja' : 'Ventas', 'Registró cobro de S/ '.number_format((float) $comprobante->total, 2).' con '.$metodo.' · '.$comprobante->folio(), $comprobante);

        return $comprobante;
    }
}
