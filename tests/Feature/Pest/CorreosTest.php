<?php

use App\Enums\EstadoCita;
use App\Jobs\EnviarRecordatoriosVacuna;
use App\Mail\PedidoConfirmado;
use App\Models\Ajuste;
use App\Models\Cita;
use App\Models\Pedido;
use App\Models\Servicio;
use App\Models\Vacuna;
use App\Notifications\CitaConfirmada;
use App\Notifications\RecordatorioVacuna;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

it('notifica la cita confirmada por correo y WhatsApp', function () {
    Notification::fake();
    $ana = usuario('ana.torres@mail.com');
    $cita = Cita::create(['mascota_id' => $ana->mascotas()->first()->id, 'servicio_id' => Servicio::first()->id, 'inicio' => now()->addDay()->setTime(10, 0), 'estado' => EstadoCita::Pendiente, 'canal' => 'web']);

    $this->actingAs(usuario('carla@huellas.vet'));
    Livewire::test('pages::admin.reservas')->call('aceptar', $cita->id);

    Notification::assertSentTo($ana, CitaConfirmada::class, function (CitaConfirmada $n, array $canales) use ($ana) {
        $html = (string) $n->toMail($ana)->render();

        return in_array('mail', $canales, true) && str_contains($html, 'Tu cita está confirmada') && str_contains($n->toWhatsApp($ana), 'confirmada');
    });
});

it('envía el recordatorio de vacuna 7 días antes y una sola vez', function () {
    Notification::fake();
    $v = Vacuna::first();
    $v->update(['refuerzo_en' => today()->addDays(7)]);

    (new EnviarRecordatoriosVacuna)->handle();
    (new EnviarRecordatoriosVacuna)->handle();

    Notification::assertSentToTimes($v->mascota->user, RecordatorioVacuna::class, 1);
    expect($v->fresh()->recordatorio_enviado_en)->not->toBeNull();
});

it('no envía recordatorios si están desactivados en Configuración', function () {
    Notification::fake();
    Vacuna::first()->update(['refuerzo_en' => today()->addDays(7)]);
    Ajuste::guardar('recordatorios', ['vacunas' => false]);

    (new EnviarRecordatoriosVacuna)->handle();

    Notification::assertNothingSent();
});

it('usa la plantilla de la clínica en los correos de seguridad', function () {
    $ana = usuario('ana.torres@mail.com');

    $verificar = (string) (new VerifyEmail)->toMail($ana)->render();
    $reset = (string) (new ResetPassword('token-123'))->toMail($ana)->render();

    expect($verificar)->toContain('Confirma tu correo, Ana')->toContain('Verificar mi correo')->toContain('RUC 20612345678')
        ->and($reset)->toContain('Crear nueva contraseña')->toContain('token-123');
});

it('arma el correo de pedido con la boleta adjunta', function () {
    $pedido = Pedido::where('codigo', 'P-10482')->sole();
    $mail = new PedidoConfirmado($pedido);

    $mail->assertHasSubject('Pedido P-10482 confirmado');
    $mail->assertSeeInHtml('Recibimos tu pedido');
    $mail->assertSeeInHtml('S/ 153.50');
    $mail->assertHasAttachedData((string) $pedido->comprobante->xml, 'B001-0485.xml', ['mime' => 'application/xml']);
});
