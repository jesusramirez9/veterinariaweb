<?php

use App\Enums\EstadoCompra;
use App\Enums\EstadoSunat;
use App\Models\Caja;
use App\Models\Campana;
use App\Models\Certificado;
use App\Models\Cirugia;
use App\Models\Comprobante;
use App\Models\Consulta;
use App\Models\Emergencia;
use App\Models\Factura;
use App\Models\Gasto;
use App\Models\MovimientoCaja;
use App\Models\OrdenCompra;
use App\Models\OrdenLaboratorio;
use App\Models\Producto;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(fn () => $this->actingAs(usuario('laura@huellas.vet')));

it('atiende las emergencias en orden de triaje', function () {
    $rojo = Emergencia::orderBy('nivel')->first();

    Livewire::test('pages::admin.emergencias')
        ->assertSeeInOrder(['Bruno', 'Pelusa', 'Max', 'Kira'])
        ->call('atender', $rojo->id)
        ->assertSee('En atención · Dra. Laura Méndez');

    expect($rojo->fresh()->veterinario_id)->toBe(usuario('laura@huellas.vet')->id);
});

it('cobra en el punto de venta, descuenta stock y registra el movimiento de caja', function () {
    $p = Producto::where('en_tienda', true)->where('stock', '>', 2)->first();
    $stock = $p->stock;

    Livewire::test('pages::admin.tienda')
        ->call('agregar', $p->id)->call('agregar', $p->id)
        ->set('metodo', 'Plin')
        ->call('cobrar')
        ->assertHasNoErrors()
        ->assertSee('emitida · S/ '.number_format((float) $p->precio * 2, 2).' con Plin');

    $c = Comprobante::latest('id')->first();
    expect($p->fresh()->stock)->toBe($stock - 2)
        ->and($c->serie)->toBe('B001')
        ->and($c->estado_sunat)->toBe(EstadoSunat::Aceptado)
        ->and($c->cdr)->not->toBeNull()
        ->and(MovimientoCaja::where('comprobante_id', $c->id)->where('metodo', 'Plin')->exists())->toBeTrue()
        ->and($p->movimientos()->where('cantidad', -2)->exists())->toBeTrue();
});

it('no cobra si la caja está cerrada', function () {
    Livewire::test('pages::admin.caja')->call('cerrar');
    expect(Caja::whereNull('cerrada_at')->exists())->toBeFalse();

    $p = Producto::where('en_tienda', true)->where('stock', '>', 0)->first();
    Livewire::test('pages::admin.tienda')->call('agregar', $p->id)->call('cobrar')->assertHasErrors('caja');
});

it('abre la caja con monto inicial y valida el monto', function () {
    Livewire::test('pages::admin.caja')->call('cerrar');

    Livewire::test('pages::admin.caja')
        ->set('montoApertura', 'abc')->call('abrir')->assertHasErrors('montoApertura')
        ->set('montoApertura', '250')->call('abrir')->assertHasNoErrors()
        ->assertSee('Caja abierta');

    expect((float) Caja::whereNull('cerrada_at')->sole()->saldo())->toBe(250.0);
});

it('registra el pago de una factura con IGV y emite el comprobante', function () {
    $f = Factura::where('codigo', 'F-2318')->sole();
    expect((float) $f->total)->toBe(round(2250 * 1.18, 2));

    Livewire::test('pages::admin.facturacion')
        ->call('abrir', $f->id)->set('metodo', 'Transferencia')
        ->call('registrarPago')->assertHasNoErrors();

    expect($f->fresh()->pagada_at)->not->toBeNull()
        ->and((float) $f->comprobante->total)->toBe((float) $f->total)
        ->and(MovimientoCaja::where('comprobante_id', $f->comprobante->id)->value('monto'))->toEqual($f->total);
});

it('reenvía los comprobantes pendientes y rechazados a SUNAT', function () {
    expect(Comprobante::where('estado_sunat', '!=', EstadoSunat::Aceptado)->count())->toBe(3);

    Livewire::test('pages::admin.sunat')->call('reenviar')->assertSee('Se reenviaron 3 comprobantes');

    expect(Comprobante::where('estado_sunat', '!=', EstadoSunat::Aceptado)->count())->toBe(0);
});

it('descarga XML y CDR de un comprobante', function () {
    $c = Comprobante::where('estado_sunat', EstadoSunat::Aceptado)->first();

    $this->get(route('comprobantes.descargar', [$c, 'xml']))->assertOk()->assertHeader('Content-Type', 'application/xml');
    $this->get(route('comprobantes.descargar', [$c, 'cdr']))->assertOk();
    $this->get(route('comprobantes.descargar', [$c, 'pdf']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
});

it('recibe una orden de compra y suma el stock', function () {
    $oc = OrdenCompra::where('estado', EstadoCompra::EnCamino)->with('items.producto')->sole();
    $item = $oc->items->first();
    $antes = $item->producto->stock;

    Livewire::test('pages::admin.compras')->call('recibir', $oc->id);

    expect($oc->fresh()->estado)->toBe(EstadoCompra::Recibida)
        ->and($item->producto->fresh()->stock)->toBe($antes + $item->cantidad)
        ->and(Activity::where('log_name', 'Inventario')->where('description', 'like', '%'.$oc->codigo.'%')->exists())->toBeTrue();
});

it('marca el checklist quirúrgico', function () {
    $c = Cirugia::whereJsonContains('checklist', false)->first();
    $pendiente = array_search(false, $c->checklist, true);

    Livewire::test('pages::admin.cirugias')->call('marcar', $c->id, $pendiente);

    expect($c->fresh()->checklist[$pendiente])->toBeTrue();
});

it('adjunta resultados de laboratorio a la historia clínica', function () {
    $o = OrdenLaboratorio::where('estado', 'listo')->whereNull('adjuntado_at')->first();

    Livewire::test('pages::admin.laboratorio')->call('abrir', $o->id)->call('adjuntar');

    expect($o->fresh()->adjuntado_at)->not->toBeNull()
        ->and(Consulta::where('mascota_id', $o->mascota_id)->where('motivo', 'like', '%'.$o->examen)->exists())->toBeTrue();
});

it('firma un certificado y permite descargarlo', function () {
    Livewire::test('pages::admin.certificados')
        ->call('elegirTipo', 'microchip')
        ->call('firmar')
        ->assertSee('Firmado digitalmente');

    $cert = Certificado::latest('id')->first();
    expect($cert->firmado_at)->not->toBeNull()->and($cert->firma)->not->toBeEmpty();
    $this->get(route('certificados.pdf', $cert))->assertOk();
});

it('paga un gasto pendiente', function () {
    $g = Gasto::whereNull('pagado_at')->first();

    Livewire::test('pages::admin.gastos')->call('pagar', $g->id)->assertSee('Pagado');

    expect($g->fresh()->pagado_at)->not->toBeNull();
});

it('filtra la auditoría por módulo', function () {
    Livewire::test('pages::admin.auditoria')
        ->call('filtrar', 'Recetas')
        ->assertSee('Emitió receta de meloxicam')
        ->assertDontSee('Abrió caja con S/ 300.00');
});

it('responde mensajes y envía campañas', function () {
    Livewire::test('pages::admin.mensajes')
        ->call('usar', 'Confirmar cita')
        ->assertSet('borrador', '¿Nos confirma su cita de mañana? Responda SÍ o NO.')
        ->call('enviar')->assertHasNoErrors()
        ->call('enviarCampana', Campana::first()->id)
        ->assertSee('Enviada');
});
