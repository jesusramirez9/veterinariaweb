<?php

namespace Tests\Feature;

use App\Enums\EstadoCita;
use App\Models\Cita;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Reclamacion;
use App\Models\Servicio;
use App\Models\User;
use App\Support\Cart;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClinicaFlowsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_invitado_compra_con_delivery_y_factura(): void
    {
        $p = Producto::firstOrFail();
        $stock = $p->stock;
        Cart::add($p->id, 2);

        Livewire::test('pages::portal.checkout')
            ->set('nombre', 'Carlos Huamán')->set('documento', '45678912')
            ->set('telefono', '987654321')->set('email', 'carlos@mail.com')
            ->call('next')->assertSet('step', 1)
            ->set('entrega', 'delivery')->set('direccion', 'Av. Larco 123, Miraflores')
            ->call('next')->assertSet('step', 2)
            ->set('comprobante', 'factura')->call('next')->assertHasErrors(['ruc', 'razon_social'])
            ->set('ruc', '20123456789')->set('razon_social', 'Empresa S.A.C.')
            ->call('next')->assertHasNoErrors()->assertSee('¡Pedido confirmado!');

        $pedido = Pedido::with('items')->where('cliente_email', 'carlos@mail.com')->sole();
        $this->assertNull($pedido->user_id);
        $this->assertEquals((float) $p->precio * 2 + config('clinica.envio_delivery'), (float) $pedido->total);
        $this->assertSame($stock - 2, $p->fresh()->stock);
        $this->assertSame(0, Cart::count());
    }

    public function test_cliente_reserva_y_cancela_una_cita(): void
    {
        $ana = User::where('email', 'ana.torres@mail.com')->firstOrFail();
        $this->actingAs($ana);
        $mascota = $ana->mascotas()->firstOrFail();
        $servicio = Servicio::where('es_teleconsulta', false)->firstOrFail();

        $c = Livewire::test('pages::portal.reservar')
            ->call('$set', 'mascota_id', $mascota->id)->call('next')
            ->call('$set', 'servicio_id', $servicio->id)->call('next')->assertSet('step', 2);

        $dia = $c->get('dias')[0]->toDateString();
        $c->call('pickDia', $dia)->call('$set', 'hora', '10:00')->call('next')->assertSet('step', 3)
            ->call('next')->assertSee('¡Cita reservada!');

        $cita = Cita::where('canal', 'web')->sole();
        $this->assertSame(EstadoCita::Pendiente, $cita->estado);

        Livewire::test('pages::portal.cuenta.citas')->call('cancelar', $cita->id);
        $this->assertSame(EstadoCita::Cancelada, $cita->fresh()->estado);
    }

    public function test_libro_de_reclamaciones_genera_numero_correlativo(): void
    {
        Livewire::test('pages::portal.reclamaciones')
            ->set('nombre', 'Carlos Huamán')->set('documento', '45678912')->set('domicilio', 'Lima')
            ->set('telefono', '987654321')->set('email', 'carlos@mail.com')
            ->set('descripcion_bien', 'Consulta general')->set('detalle', 'Demora en la atención')
            ->set('pedido', 'Mejorar los tiempos')->set('acepto', true)
            ->call('enviar')->assertHasNoErrors();

        $this->assertSame('000001-'.now()->year, Reclamacion::sole()->numero);
    }

    public function test_cliente_actualiza_su_perfil_con_fortify(): void
    {
        $ana = User::where('email', 'ana.torres@mail.com')->firstOrFail();
        $this->actingAs($ana);

        Livewire::test('pages::portal.cuenta.perfil')
            ->set('profile.phone', '999 888 777')->set('profile.address', 'Av. Brasil 100')
            ->call('saveProfile')->assertHasNoErrors()->assertSet('saved', 'Guardado.');

        $this->assertSame('999 888 777', $ana->fresh()->phone);
    }

    public function test_activar_2fa_exige_confirmar_contrasena(): void
    {
        $this->actingAs(User::where('email', 'ana.torres@mail.com')->firstOrFail());

        Livewire::test('pages::portal.cuenta.perfil')->call('enable2fa')->assertRedirect(route('password.confirm'));
        Livewire::test('pages::portal.cuenta.perfil')->set('passkeyName', 'Mi celular')->call('agregarPasskey')->assertRedirect(route('password.confirm'));

        session()->passwordConfirmed();

        Livewire::test('pages::portal.cuenta.perfil')->call('enable2fa')->assertSee('Pendiente de confirmar');
        Livewire::test('pages::portal.cuenta.perfil')->set('passkeyName', 'Mi celular')->call('agregarPasskey')
            ->assertDispatched('passkey-register', name: 'Mi celular');
    }

    public function test_recepcion_acepta_reserva_web(): void
    {
        $this->actingAs(User::where('email', 'carla@huellas.vet')->firstOrFail());
        $cita = Cita::firstOrFail();
        $cita->update(['estado' => EstadoCita::Pendiente, 'canal' => 'web']);

        Livewire::test('pages::admin.reservas')->call('aceptar', $cita->id);

        $this->assertSame(EstadoCita::Programada, $cita->fresh()->estado);
    }

    public function test_solo_el_administrador_edita_permisos(): void
    {
        $this->actingAs(User::where('email', 'laura@huellas.vet')->firstOrFail());
        Livewire::test('pages::admin.usuarios')->call('toggle', 'Recepción', 'inventario');
        $this->assertTrue(User::where('email', 'carla@huellas.vet')->firstOrFail()->can('ver-inventario'));
    }
}
