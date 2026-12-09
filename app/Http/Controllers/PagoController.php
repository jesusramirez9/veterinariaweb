<?php

namespace App\Http\Controllers;

use App\Actions\Ventas\RegistrarCobro;
use App\Contracts\PasarelaPagos;
use App\Models\Factura;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PagoController extends Controller
{
    /**
     * POST /pagos/{factura}: el cliente paga una cuenta pendiente desde el portal.
     */
    public function store(Request $request, Factura $factura, PasarelaPagos $pasarela, RegistrarCobro $cobrar): RedirectResponse
    {
        $user = $request->user();
        abort_unless($factura->user_id === $user->id, 403);

        $datos = $request->validate([
            'metodo' => ['required', 'in:Yape,Plin,Tarjeta'],
            'token' => ['nullable', 'string', 'max:255'], // TODO: token de la pasarela (tarjeta) o id de la operación (billetera)
        ], ['metodo.in' => 'Elige Yape, Plin o tarjeta.'], ['metodo' => 'método de pago']);

        if ($factura->pagada_at) {
            return to_route('cuenta.pagos')->with('ok', 'Esta cuenta ya estaba pagada.');
        }

        $cobro = $pasarela->cobrar((float) $factura->total, $datos['metodo'], $factura->codigo, $datos['token'] ?? null);
        if (! $cobro->aprobado) {
            return back()->withErrors(['pago' => $cobro->mensaje ?: 'El pago no fue aprobado.']);
        }

        $comprobante = DB::transaction(function () use ($factura, $user, $datos, $cobro, $cobrar) {
            $f = Factura::with('items', 'mascota')->lockForUpdate()->findOrFail($factura->id);
            abort_if($f->pagada_at !== null, 409, 'Esta cuenta ya fue pagada.');

            $c = $cobrar(
                metodo: $datos['metodo'],
                clienteNombre: $user->name,
                documento: $user->document ?? '00000000',
                concepto: $f->items->pluck('descripcion')->implode(', ').($f->mascota ? ' · '.$f->mascota->nombre : ''),
                items: array_values($f->items->map(fn ($i) => [$i->descripcion, 1, round((float) $i->monto * (1 + config('clinica.igv')), 2)])->all()),
                relaciones: ['user_id' => $user->id, 'factura_id' => $f->id],
                referencia: $cobro->referencia,
            );
            $f->update(['pagada_at' => now()]);

            return $c;
        });

        return to_route('cuenta.pagos')->with('ok', 'Pago confirmado. Emitimos tu '.mb_strtolower($comprobante->tipoLabel()).' '.$comprobante->folio().'.');
    }
}
