<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_auth_views_render(): void
    {
        foreach (['/login', '/register', '/forgot-password', '/reset-password/token'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_cliente_se_registra_y_debe_verificar_su_correo(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Carlos Huamán',
            'document' => '45678912',
            'phone' => '987 654 321',
            'email' => 'carlos@mail.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => 'on',
            'marketing' => 'on',
        ])->assertRedirect('/cuenta');

        $user = User::where('email', 'carlos@mail.com')->firstOrFail();
        $this->assertTrue($user->marketing_opt_in);
        $this->assertSame('45678912', $user->document);
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->get('/cuenta')->assertRedirect('/email/verify');
        $this->get('/email/verify')->assertOk()->assertSee('Verifica tu correo');
    }

    public function test_registro_exige_aceptar_terminos(): void
    {
        $this->post('/register', [
            'name' => 'Sin Términos',
            'document' => '45678913',
            'phone' => '987 654 321',
            'email' => 'sinterminos@mail.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('terms');
    }

    public function test_cliente_ingresa_a_su_cuenta(): void
    {
        $this->post('/login', ['email' => 'ana.torres@mail.com', 'password' => 'password'])
            ->assertRedirect(route('cuenta.resumen'));
    }

    public function test_personal_ingresa_al_panel(): void
    {
        $this->post('/login', ['email' => 'carla@huellas.vet', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_usuario_con_2fa_pasa_por_el_desafio(): void
    {
        $user = User::where('email', 'ana.torres@mail.com')->firstOrFail();
        $user->forceFill([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt(json_encode(['code-one'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/two-factor-challenge');

        $this->get('/two-factor-challenge')->assertOk()->assertSee('Verificación en dos pasos');

        $this->post('/two-factor-challenge', ['recovery_code' => 'code-one'])
            ->assertRedirect(route('cuenta.resumen'));
    }

    public function test_passkey_login_options_estan_disponibles(): void
    {
        $this->getJson('/passkeys/login/options')
            ->assertOk()
            ->assertJsonStructure(['options' => ['challenge']]);
    }

    public function test_perfil_exige_confirmar_contrasena_para_gestionar_passkeys(): void
    {
        $user = User::where('email', 'ana.torres@mail.com')->firstOrFail();

        $this->actingAs($user)->getJson('/user/passkeys/options')->assertStatus(423);

        $this->actingAs($user)->get('/user/confirm-password')->assertOk()->assertSee('Confirma tu contraseña');
    }
}
