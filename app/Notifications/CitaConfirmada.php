<?php

namespace App\Notifications;

use App\Models\Cita;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CitaConfirmada extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Cita $cita)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail', WhatsAppChannel::class];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $c = $this->cita->loadMissing('mascota', 'servicio', 'sucursal', 'veterinario');
        $cuando = ucfirst($c->inicio->isoFormat('dddd D [de] MMMM'));

        return (new MailMessage)
            ->subject('Cita confirmada · '.$c->mascota->nombre.', '.mb_strtolower($cuando))
            ->view('mail.huellas', [
                'title' => 'Tu cita está confirmada',
                'intro' => 'Te esperamos con '.$c->mascota->nombre.'. Llega 10 minutos antes y trae su carnet de vacunas si lo tienes en papel.',
                'rows' => array_values(array_filter([
                    ['Servicio', $c->servicio->nombre],
                    ['Fecha', ucfirst($c->inicio->isoFormat('dddd D MMM YYYY · HH:mm'))],
                    ['Sede', $c->sucursal ? $c->sucursal->nombre.' · '.$c->sucursal->direccion : 'Teleconsulta · videollamada'],
                    $c->veterinario ? ['Veterinario/a', $c->veterinario->name] : null,
                    $c->motivo ? ['Indicaciones', $c->motivo] : null,
                ])),
                'cta' => 'Ver o reprogramar',
                'url' => route('cuenta.citas'),
                'note' => 'Puedes cancelar sin costo hasta 4 horas antes desde Mis citas.',
            ]);
    }

    public function toWhatsApp(object $notifiable): string
    {
        $c = $this->cita;

        return 'Clínica Huellas: tu cita de '.$c->servicio->nombre.' para '.$c->mascota->nombre.' está confirmada para el '.$c->inicio->isoFormat('dddd D [de] MMMM [a las] HH:mm').'.';
    }
}
