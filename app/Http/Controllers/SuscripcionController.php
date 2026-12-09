<?php

namespace App\Http\Controllers;

use App\Actions\Ventas\RegistrarCobro;
use App\Contracts\PasarelaPagos;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Support\Auditoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SuscripcionController extends Controller
{
    /**
     * POST /planes/{plan}/suscripciones: cobra la primera cuota y activa el plan.
     */
    public function store(Request $request, Plan $plan, PasarelaPagos $pasarela, RegistrarCobro $cobrar): RedirectResponse
    {
        $user = $request->user();
        $datos = $request->validate([
            'mascota_id' => ['required', Rule::exists('mascotas', 'id')->where('user_id', $user->id)->whereNull('deleted_at')],
            'token' => ['nullable', 'string', 'max:255'], // TODO: token de la tarjeta generado por el SDK de la pasarela
        ], [
            'mascota_id.required' => 'Elige para qué mascota es el plan.',
            'mascota_id.exists' => 'Elige una de tus mascotas.',
        ]);

        if (Suscripcion::where('mascota_id', $datos['mascota_id'])->where('estado', 'activa')->exists()) {
            return back()->withErrors(['mascota_id' => 'Esta mascota ya tiene un plan activo.'])->withInput();
        }

        $cobro = $pasarela->cobrar((float) $plan->precio, 'Tarjeta', $plan->nombre, $datos['token'] ?? null);
        if (! $cobro->aprobado) {
            return back()->withErrors(['pago' => $cobro->mensaje ?: 'El pago no fue aprobado.'])->withInput();
        }

        $suscripcion = DB::transaction(function () use ($user, $plan, $datos, $cobro, $cobrar) {
            $s = Suscripcion::create([
                'user_id' => $user->id, 'plan_id' => $plan->id, 'mascota_id' => $datos['mascota_id'],
                'estado' => 'activa', 'inicio' => today(), 'proximo_cobro' => today()->addMonthNoOverflow(),
            ]);
            $cobrar(
                metodo: 'Tarjeta',
                clienteNombre: $user->name,
                documento: $user->document ?? '00000000',
                concepto: $plan->nombre.' · '.$s->mascota->nombre,
                items: [[$plan->nombre.' · cuota mensual', 1, (float) $plan->precio]],
                relaciones: ['user_id' => $user->id, 'suscripcion_id' => $s->id],
                referencia: $cobro->referencia,
            );

            return $s;
        });

        return to_route('planes')->with('plan_activado', 'SUS-'.(5120 + $suscripcion->id));
    }

    public function destroy(Request $request, Suscripcion $suscripcion): RedirectResponse
    {
        abort_unless($suscripcion->user_id === $request->user()->id, 403);

        if ($suscripcion->estado === 'activa') {
            $suscripcion->update(['estado' => 'cancelada', 'cancelada_at' => now()]);
            Auditoria::registrar('Ventas', 'El cliente canceló '.$suscripcion->plan->nombre.' de '.$suscripcion->mascota->nombre, $suscripcion);
        }

        return to_route('cuenta.plan')->with('ok', 'Cancelamos tu plan. No se harán más cobros.');
    }
}
