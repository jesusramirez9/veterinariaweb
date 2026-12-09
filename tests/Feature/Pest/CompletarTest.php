<?php

use App\Contracts\WhatsApp;
use App\Enums\EstadoCita;
use App\Enums\NivelTriaje;
use App\Jobs\EnviarCampana;
use App\Mail\CampanaMail;
use App\Models\Adjunto;
use App\Models\Campana;
use App\Models\Cita;
use App\Models\Emergencia;
use App\Models\Gasto;
use App\Models\Mascota;
use App\Models\OrdenCompra;
use App\Models\Pedido;
use App\Models\Plan;
use App\Models\Producto;
use App\Models\Servicio;
use App\Support\Cart;
use App\Support\PleRegistroCompras;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

describe('panel', function () {
    beforeEach(fn () => $this->actingAs(usuario('laura@huellas.vet')));

    it('registra la llegada de un paciente a emergencias', function () {
        $m = Mascota::where('nombre', 'Luna')->first();

        Livewire::test('pages::admin.emergencias')
            ->set('formulario', true)
            ->call('registrar')->assertHasErrors(['mascotaId', 'motivo'])
            ->set('mascotaId', $m->id)->set('nivel', NivelTriaje::Rojo->value)->set('motivo', 'Ingirió chocolate')->set('signos', 'FC 160')
            ->call('registrar')->assertHasNoErrors()
            ->assertSee('Ingirió chocolate');

        $e = Emergencia::where('mascota_id', $m->id)->latest('id')->first();
        expect($e->nivel)->toBe(NivelTriaje::Rojo)->and($e->atendida_at)->toBeNull();
    });

    it('descuenta las salidas del lote que vence primero (FEFO)', function () {
        $p = Producto::create(['nombre' => 'Amoxicilina 250 mg', 'slug' => 'amoxicilina-250', 'categoria' => 'Medicamentos', 'precio' => 2, 'stock' => 0, 'stock_minimo' => 5, 'en_tienda' => false]);
        $p->ajustarStock(10, 'Compra', 'OC-1', 'AM-02', today()->addYear());
        $p->ajustarStock(6, 'Compra', 'OC-2', 'AM-01', today()->addMonth());

        Livewire::test('pages::admin.inventario')
            ->set('productoId', $p->id)
            ->assertSet('loteId', $p->lotes()->where('codigo', 'AM-01')->value('id'))
            ->set('loteId', null)->set('cantidad', '8')->set('motivo', 'Uso en consulta')
            ->call('registrarSalida')->assertHasNoErrors();

        expect($p->fresh()->stock)->toBe(8)
            ->and($p->lotes()->where('codigo', 'AM-01')->value('cantidad'))->toBe(0)
            ->and($p->lotes()->where('codigo', 'AM-02')->value('cantidad'))->toBe(8);

        Livewire::test('pages::admin.inventario')->set('productoId', $p->id)->set('cantidad', '99')
            ->call('registrarSalida')->assertHasErrors('cantidad');
    });

    it('crea el lote al recibir una orden de compra', function () {
        $oc = OrdenCompra::where('codigo', 'OC-0331')->first();
        Livewire::test('pages::admin.compras')->call('recibir', $oc->id);

        expect(Producto::where('nombre', 'Ketamina 50 ml')->first()->lotes()->where('codigo', 'KT-0061')->value('cantidad'))->toBe(10);
    });

    it('emite y anula recetas desde la ficha del paciente', function () {
        $m = Mascota::where('nombre', 'Toby')->first();

        Livewire::test('pages::admin.pacientes.show', ['mascota' => $m])
            ->set('tab', 'recetas')->assertSee('Meloxicam 1.5 mg/ml')
            ->set('nuevaReceta', true)
            ->set('medicamento', 'Amoxicilina 250 mg')->set('indicaciones', '1 tableta cada 12 h por 7 días')
            ->call('emitirReceta')->assertHasNoErrors()
            ->assertSee('Amoxicilina 250 mg');

        $r = $m->recetas()->where('medicamento', 'Amoxicilina 250 mg')->sole();
        Livewire::test('pages::admin.pacientes.show', ['mascota' => $m])->set('tab', 'recetas')->call('anularReceta', $r->id)->assertSee('Anulada');
        expect($r->fresh()->anulada_at)->not->toBeNull();
    });

    it('muestra avisos, los marca como leídos y busca en el panel', function () {
        Livewire::test('admin.barra')
            ->assertSee('Avisos')
            ->set('avisosAbiertos', true)
            ->assertSee('Emergencia en rojo')->assertSee('Comprobantes pendientes')
            ->call('marcarLeidos')
            ->set('buscar', 'Toby')
            ->assertSee('Pacientes')->assertSee(route('admin.pacientes.show', Mascota::where('nombre', 'Toby')->first()));

        expect(usuario('laura@huellas.vet')->fresh()->avisos_leidos_at)->not->toBeNull();
    });

    it('agenda una cita desde «+ Nueva cita»', function () {
        $m = Mascota::where('nombre', 'Luna')->first();
        $vet = usuario('andres@huellas.vet');

        Livewire::test('admin.barra')
            ->call('abrirModal')->assertSee('Nueva cita')
            ->set('mascotaId', $m->id)->set('hora', '16:30')->set('veterinarioId', $vet->id)->set('motivo', 'Vacunación')
            ->call('agendar')->assertHasNoErrors()->assertRedirect(route('admin.agenda'));

        $c = Cita::where('mascota_id', $m->id)->whereDate('inicio', today())->where('canal', 'recepcion')->latest('id')->first();
        expect($c->inicio->format('H:i'))->toBe('16:30')
            ->and($c->veterinario_id)->toBe($vet->id)
            ->and($c->servicio->nombre)->toBe('Vacunación')
            ->and($c->estado)->toBe(EstadoCita::Programada);
    });

    it('muestra el panel como otro rol y vuelve a Administrador', function () {
        Livewire::test('pages::admin.usuarios')
            ->assertSee('Ver el panel como')->assertSee('L–S 9–15')->assertSee('Cirujana')
            ->call('verComo', 'Auxiliar')->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))
            ->assertSee('Vista previa del panel con el rol')
            ->assertSee(route('admin.inventario'))->assertDontSee(route('admin.facturacion'));

        $this->post(route('admin.vista-previa.salir'))->assertRedirect(route('admin.usuarios'));
        $this->get(route('admin.dashboard'))->assertDontSee('Vista previa del panel con el rol')->assertSee(route('admin.facturacion'));
    });

    it('envía la campaña al segmento por WhatsApp y correo', function () {
        Mail::fake();
        $wa = Mockery::spy(WhatsApp::class);
        $this->app->instance(WhatsApp::class, $wa);
        $campana = tap(Campana::where('clave', 'vacunas')->first())->update(['canal' => 'WhatsApp + Email']);
        $alcance = $campana->destinatarios()->count();
        expect($alcance)->toBeGreaterThan(0);

        Livewire::test('pages::admin.mensajes')->call('enviarCampana', $campana->id)->assertSee('Enviada');

        expect($campana->fresh()->enviados)->toBe($alcance);
        $wa->shouldHaveReceived('enviar')->times($alcance);
        Mail::assertQueued(CampanaMail::class);
    });

    it('registra gastos y exporta el Registro de Compras PLE 8.1', function () {
        Livewire::test('pages::admin.gastos')
            ->set('formulario', true)
            ->set('concepto', 'Gasas y vendas')->set('proveedor', 'Insumos Médicos Lima S.A.C.')->set('categoria', 'Proveedores')
            ->set('monto', '236')->set('comprobante_tipo', '01')->set('proveedor_ruc', '123')
            ->call('registrar')->assertHasErrors(['proveedor_ruc', 'serie', 'numero'])
            ->set('proveedor_ruc', '20123456789')->set('serie', 'f003')->set('numero', '00001234')
            ->call('registrar')->assertHasNoErrors();

        $g = Gasto::where('concepto', 'Gasas y vendas')->sole();
        expect($g->serie)->toBe('F003')->and($g->base())->toBe(200.0)->and($g->igv())->toBe(36.0);

        $txt = PleRegistroCompras::generar(Gasto::all(), now()->startOfMonth());
        $linea = collect(explode("\r\n", trim($txt)))->first(fn ($l) => str_contains($l, '20123456789'));
        $campos = explode('|', $linea);
        expect($campos)->toHaveCount(43) // 42 campos + separador final
            ->and($campos[0])->toBe(now()->format('Ym').'00')
            ->and($campos[5])->toBe('01')->and($campos[6])->toBe('F003')->and($campos[8])->toBe('1234')
            ->and($campos[13])->toBe('200.00')->and($campos[14])->toBe('36.00')->and($campos[23])->toBe('236.00')
            ->and($txt)->not->toContain('Planilla');
        expect(PleRegistroCompras::nombreArchivo(now()->startOfMonth(), true))
            ->toBe('LE'.config('clinica.empresa.ruc').now()->format('Ym').'00080100001111.txt');

        Livewire::test('pages::admin.gastos')->call('exportar')->assertFileDownloaded(PleRegistroCompras::nombreArchivo(now()->startOfMonth(), true));
    });
});

describe('portal', function () {
    it('aplica el descuento del plan de salud en el checkout', function () {
        Mail::fake();
        $ana = usuario('ana.torres@mail.com');
        $plan = Plan::where('slug', 'salud-total')->first(); // 15 % en tienda
        $ana->suscripciones()->create(['plan_id' => $plan->id, 'mascota_id' => $ana->mascotas()->value('id'), 'inicio' => today(), 'proximo_cobro' => today()->addMonth()]);
        $this->actingAs($ana);

        $p = Producto::where('en_tienda', true)->where('stock', '>', 1)->where('precio', '>', 10)->first();
        Cart::add($p->id, 2);
        $esperado = round(round((float) $p->precio * 0.85, 2) * 2, 2);

        Livewire::test('pages::portal.checkout')
            ->assertSee('Descuento Plan Salud Total')
            ->call('next')->call('next')->set('pago', 'Yape')->call('next')
            ->assertHasNoErrors()->assertSee('¡Pedido confirmado!');

        $pedido = Pedido::where('user_id', $ana->id)->latest('id')->first();
        expect((float) $pedido->total)->toBe($esperado)
            ->and((float) $pedido->descuento)->toBe(round((float) $p->precio * 2 - $esperado, 2))
            ->and((float) $pedido->comprobante->total)->toBe($esperado);
    });

    it('comparte fotos en la teleconsulta y solo el dueño o el personal las ven', function () {
        Storage::fake('local');
        $ana = usuario('ana.torres@mail.com');
        $m = $ana->mascotas()->first();
        $cita = Cita::create(['mascota_id' => $m->id, 'servicio_id' => Servicio::where('es_teleconsulta', true)->value('id'), 'inicio' => now()->addHour(), 'estado' => EstadoCita::Programada, 'canal' => 'web']);
        $this->actingAs($ana);

        Livewire::test('pages::portal.teleconsulta', ['cita' => $cita])
            ->set('archivos', [UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf')])->assertHasErrors('archivos.0')
            ->set('archivos', [UploadedFile::fake()->image('oreja.jpg')])->assertHasNoErrors();

        $a = Adjunto::sole();
        Storage::disk('local')->assertExists($a->path);
        expect($a->cita_id)->toBe($cita->id)->and($a->tipo)->toBe('foto');

        $this->get(route('adjuntos.show', $a))->assertOk();
        $this->actingAs(usuario('andres@huellas.vet'))->get(route('adjuntos.show', $a))->assertOk();
        $otro = Mascota::where('user_id', '!=', $ana->id)->first()->user;
        $this->actingAs($otro)->get(route('adjuntos.show', $a))->assertForbidden();
    });
});

it('encola la campaña sin bloquear la pantalla', function () {
    Queue::fake();
    $this->actingAs(usuario('laura@huellas.vet'));
    Livewire::test('pages::admin.mensajes')->call('enviarCampana', Campana::first()->id);
    Queue::assertPushed(EnviarCampana::class);
});
