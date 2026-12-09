<?php

use App\Enums\EstadoCita;
use App\Mail\PedidoConfirmado;
use App\Models\Cita;
use App\Models\Comprobante;
use App\Models\Factura;
use App\Models\Pedido;
use App\Models\Plan;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\Suscripcion;
use App\Support\Cart;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

it('muestra las pestañas de la cuenta con sus contadores', function (string $tab) {
    $this->actingAs(usuario('ana.torres@mail.com'))->get(route('cuenta.'.$tab))->assertOk();
})->with(['resumen', 'mascotas', 'citas', 'plan', 'pagos', 'pedidos', 'comprobantes', 'mensajes', 'perfil']);

it('avisa de la deuda en el resumen', function () {
    $this->actingAs(usuario('ana.torres@mail.com'))
        ->get(route('cuenta.resumen'))
        ->assertSee('Tienes 2 pagos pendientes por S/ 330.00.');
});

it('contrata un plan de salud y emite la boleta', function () {
    $ana = usuario('ana.torres@mail.com');
    $plan = Plan::where('slug', 'salud-total')->sole();
    $luna = $ana->mascotas()->where('nombre', 'Luna')->sole();

    $this->actingAs($ana)
        ->post(route('planes.suscribir', $plan), ['mascota_id' => $luna->id])
        ->assertRedirect(route('planes'))
        ->assertSessionHas('plan_activado');

    $s = Suscripcion::sole();
    expect($s->estado)->toBe('activa')
        ->and(Comprobante::where('suscripcion_id', $s->id)->value('total'))->toEqual('69.00');

    $this->post(route('planes.suscribir', $plan), ['mascota_id' => $luna->id])->assertSessionHasErrors('mascota_id');
    $this->get(route('cuenta.plan'))->assertSee('Plan Salud Total · Luna');
});

it('no permite contratar un plan para la mascota de otro cliente', function () {
    $ajena = usuario('jsalas@mail.com')->mascotas()->first();

    $this->actingAs(usuario('ana.torres@mail.com'))
        ->post(route('planes.suscribir', 'esencial'), ['mascota_id' => $ajena->id])
        ->assertSessionHasErrors('mascota_id');
});

it('paga una cuenta pendiente desde el portal', function () {
    $ana = usuario('ana.torres@mail.com');
    $f = Factura::where('codigo', 'F-2320')->sole();

    $this->actingAs($ana)
        ->post(route('pagos.pagar', $f), ['metodo' => 'Yape'])
        ->assertRedirect(route('cuenta.pagos'))
        ->assertSessionHas('ok');

    expect($f->fresh()->pagada_at)->not->toBeNull()
        ->and((float) $f->comprobante->total)->toBe(180.0);

    $this->post(route('pagos.pagar', Factura::where('codigo', 'F-2318')->sole()), ['metodo' => 'Yape'])->assertForbidden();
});

it('solo deja descargar los comprobantes propios', function () {
    $propio = Comprobante::where('user_id', usuario('ana.torres@mail.com')->id)->first();
    $ajeno = Comprobante::where('user_id', usuario('jsalas@mail.com')->id)->first();

    $this->actingAs(usuario('ana.torres@mail.com'));
    $this->get(route('comprobantes.descargar', [$propio, 'xml']))->assertOk();
    $this->get(route('comprobantes.descargar', [$ajeno, 'xml']))->assertForbidden();
});

it('envía mensajes a la clínica', function () {
    $this->actingAs(usuario('ana.torres@mail.com'));

    Livewire::test('pages::portal.cuenta.mensajes')
        ->set('borrador', '')->call('enviar')->assertHasErrors('borrador')
        ->set('borrador', '¿Atienden el domingo?')->call('enviar')->assertHasNoErrors()
        ->assertSee('¿Atienden el domingo?');

    expect(usuario('ana.torres@mail.com')->conversacion->no_leidos_clinica)->toBe(1);
});

it('lleva la teleconsulta de la sala de espera al pago', function () {
    $ana = usuario('ana.torres@mail.com');
    $tele = Servicio::where('es_teleconsulta', true)->sole();
    $cita = Cita::create(['mascota_id' => $ana->mascotas()->first()->id, 'servicio_id' => $tele->id, 'inicio' => now()->addMinutes(5), 'estado' => EstadoCita::Programada, 'canal' => 'web']);

    $this->actingAs($ana)->get(route('cuenta.citas'))->assertSee('Entrar a la videollamada');

    Livewire::test('pages::portal.teleconsulta', ['cita' => $cita])
        ->assertSee('Sala de espera')
        ->call('unirme')->assertSee('Silenciar')
        ->call('salir')->assertRedirect(route('cuenta.pagos'));

    expect($cita->fresh()->estado)->toBe(EstadoCita::Atendida)
        ->and((float) Factura::latest('id')->first()->total)->toBe(120.0);

    $this->actingAs(usuario('jsalas@mail.com'))->get(route('teleconsulta', $cita))->assertNotFound();
});

it('reserva una cita desde el portal', function () {
    $ana = usuario('ana.torres@mail.com');
    $this->actingAs($ana);

    $c = Livewire::test('pages::portal.reservar')
        ->call('$set', 'mascota_id', $ana->mascotas()->first()->id)->call('next')
        ->call('$set', 'servicio_id', Servicio::where('es_teleconsulta', false)->first()->id)->call('next');

    $c->call('pickDia', $c->get('dias')[0]->toDateString())->call('$set', 'hora', '15:30')->call('next')->call('next')
        ->assertSee('¡Cita reservada!');

    expect(Cita::where('canal', 'web')->sole()->estado)->toBe(EstadoCita::Pendiente);
});

it('paga el checkout en línea, emite boleta y envía el correo', function () {
    Mail::fake();
    $p = Producto::where('en_tienda', true)->where('stock', '>', 0)->first();
    $stock = $p->stock;
    Cart::add($p->id, 1);

    Livewire::test('pages::portal.checkout')
        ->set('nombre', 'Carlos Huamán')->set('documento', '45678912')->set('telefono', '987654321')->set('email', 'carlos@mail.com')
        ->call('next')->call('next')->set('pago', 'Tarjeta')->call('next')
        ->assertHasNoErrors()->assertSee('¡Pedido confirmado!');

    $pedido = Pedido::where('cliente_email', 'carlos@mail.com')->sole();
    expect($pedido->comprobante)->not->toBeNull()
        ->and($p->fresh()->stock)->toBe($stock - 1);
    Mail::assertQueued(PedidoConfirmado::class, fn ($m) => $m->hasTo('carlos@mail.com'));
});
