<?php

use App\Models\User;

it('lleva al personal al panel y al cliente a su cuenta', function (string $email, string $destino) {
    $this->post(route('login.store'), ['email' => $email, 'password' => 'password'])->assertRedirect(route($destino));
})->with([
    'administradora' => ['laura@huellas.vet', 'admin.dashboard'],
    'recepción' => ['carla@huellas.vet', 'admin.dashboard'],
    'cliente' => ['ana.torres@mail.com', 'cuenta.resumen'],
]);

it('rechaza una contraseña incorrecta', function () {
    $this->post(route('login.store'), ['email' => 'ana.torres@mail.com', 'password' => 'otra'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('registra un cliente nuevo que debe verificar su correo', function () {
    $this->post(route('register.store'), [
        'name' => 'Lucía Paredes', 'document' => '47812345', 'phone' => '987111222', 'email' => 'lucia@mail.com',
        'password' => 'Huellas-2026!', 'password_confirmation' => 'Huellas-2026!', 'terms' => '1',
    ])->assertRedirect();

    $u = User::where('email', 'lucia@mail.com')->sole();
    expect($u->hasVerifiedEmail())->toBeFalse();
    $this->get(route('cuenta.resumen'))->assertRedirect(route('verification.notice'));
});
