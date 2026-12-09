<?php

namespace Tests\Feature;

use App\Models\Mascota;
use App\Models\Producto;
use App\Models\User;
use App\Support\Cart;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicaPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_portal_publico(): void
    {
        $producto = Producto::firstOrFail();

        $this->get('/')->assertOk()->assertSee('Cuidamos a tu mascota');
        $this->get('/tienda')->assertOk()->assertSee($producto->nombre);
        $this->get('/tienda?categoria=Higiene&q=arena')->assertOk()->assertSee('Arena aglomerante');
        $this->get(route('tienda.show', $producto))->assertOk()->assertSee($producto->nombre);
        $this->get('/libro-de-reclamaciones')->assertOk();
        $this->get('/checkout')->assertRedirect('/tienda');
        $this->get('/no-existe')->assertNotFound()->assertSee('No encontramos esta página');
    }

    public function test_checkout_con_carrito(): void
    {
        $this->withSession(['carrito' => [Producto::firstOrFail()->id => 2]])
            ->get('/checkout')->assertOk()->assertSee('Finalizar compra');
    }

    public function test_area_de_cliente(): void
    {
        $ana = User::where('email', 'ana.torres@mail.com')->firstOrFail();
        $this->actingAs($ana);

        $this->get('/cuenta')->assertOk()->assertSee('Hola, Ana');
        $this->get('/cuenta/mascotas')->assertOk()->assertSee('Luna');
        $this->get(route('cuenta.mascotas', $ana->mascotas()->first()))->assertOk();
        $this->get('/cuenta/citas')->assertOk();
        $this->get('/cuenta/pedidos')->assertOk();
        $this->get('/cuenta/perfil')->assertOk()->assertSee('Passkeys')->assertSee('Autenticación en dos pasos');
        $this->get('/reservar')->assertOk()->assertSee('¿Para quién es la cita?');
        $this->get('/bienvenida')->assertOk();

        // Un cliente no entra al panel ni a mascotas ajenas
        $this->get('/admin')->assertForbidden();
        $ajena = Mascota::create(['user_id' => User::where('email', 'laura@huellas.vet')->value('id'), 'nombre' => 'Rocky', 'especie' => 'Perro']);
        $this->get(route('cuenta.mascotas', $ajena))->assertNotFound();
    }

    public function test_panel_administrador_ve_todos_los_modulos(): void
    {
        $this->actingAs(User::where('email', 'laura@huellas.vet')->firstOrFail());

        foreach (collect(config('clinica.menu'))->flatten(1) as $item) {
            $this->get(route('admin.'.$item['id']))->assertOk();
        }

        $this->get(route('admin.pacientes.show', Mascota::firstOrFail()))->assertOk()->assertSee('Historia clínica');
    }

    public function test_recepcion_solo_ve_sus_modulos(): void
    {
        $this->actingAs(User::where('email', 'carla@huellas.vet')->firstOrFail());

        $this->get(route('admin.reservas'))->assertOk();
        $this->get(route('admin.inventario'))->assertForbidden();
        $this->get(route('admin.usuarios'))->assertForbidden();
    }

    public function test_carrito_en_sesion(): void
    {
        $p = Producto::firstOrFail();

        Cart::add($p->id, 2);
        Cart::add($p->id);
        $this->assertSame(3, Cart::count());
        $this->assertEquals((float) $p->precio * 3, Cart::lines()->sum('total'));

        Cart::set($p->id, 0);
        $this->assertSame(0, Cart::count());
    }
}
