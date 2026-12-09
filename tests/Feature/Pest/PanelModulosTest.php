<?php

$menu = (require __DIR__.'/../../../config/clinica.php');
$modulos = array_column(array_merge(...array_values($menu['menu'])), 'id');

it('muestra cada módulo del panel al administrador', function (string $modulo) {
    $this->actingAs(usuario('laura@huellas.vet'))
        ->get(route('admin.'.$modulo))
        ->assertOk();
})->with($modulos);

it('respeta los permisos por rol en cada módulo', function (string $email, string $rol) use ($menu, $modulos) {
    $usuario = usuario($email);
    $permitidos = $menu['roles'][$rol];

    foreach ($modulos as $modulo) {
        $this->actingAs($usuario)
            ->get(route('admin.'.$modulo))
            ->assertStatus(in_array($modulo, $permitidos, true) ? 200 : 403);
    }
})->with([
    'veterinario' => ['andres@huellas.vet', 'Veterinario'],
    'recepción' => ['carla@huellas.vet', 'Recepción'],
    'auxiliar' => ['diego@huellas.vet', 'Auxiliar'],
]);

it('no deja entrar al panel a un cliente', function () {
    $this->actingAs(usuario('ana.torres@mail.com'))->get(route('admin.dashboard'))->assertForbidden();
});

it('pide iniciar sesión para entrar al panel', function () {
    $this->get(route('admin.caja'))->assertRedirect(route('login'));
});
