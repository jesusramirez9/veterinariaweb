<?php

namespace App\Notifications;

use App\Models\Vacuna;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RecordatorioVacuna extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Vacuna $vacuna) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail', WhatsAppChannel::class];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $v = $this->vacuna->loadMissing('mascota');
        $nombre = $v->mascota->nombre;
        $vacuna = str($v->nombre)->before(' (')->lower()->toString();
        $vence = $v->refuerzo_en->isoFormat('D [de] MMMM');

        return (new MailMessage)
            ->subject('La vacuna '.$vacuna.' de '.$nombre.' vence el '.$vence)
            ->view('mail.huellas', [
                'title' => 'Es momento del refuerzo de '.$nombre,
                'intro' => 'La vacuna '.$vacuna.' de '.$nombre.' vence esta semana. Mantenerla al día protege su salud y la de tu familia.',
                'rows' => [
                    ['Vacuna', $v->nombre],
                    ['Vence', $v->refuerzo_en->isoFormat('D MMM YYYY')],
                    ['Última aplicación', $v->aplicada_en->isoFormat('D MMM YYYY')],
                ],
                'cta' => 'Reservar vacunación',
                'url' => route('reservar'),
                'note' => 'Si ya la vacunaste en otra clínica, avísanos por WhatsApp para actualizar su carnet.',
            ]);
    }

    public function toWhatsApp(object $notifiable): string
    {
        return 'Clínica Huellas: la vacuna '.$this->vacuna->nombre.' de '.$this->vacuna->mascota->nombre.' vence el '.$this->vacuna->refuerzo_en->isoFormat('D [de] MMMM').'. Reserva en '.route('reservar');
    }
}
