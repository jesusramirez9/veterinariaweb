<?php

namespace App\Jobs;

use App\Contracts\WhatsApp;
use App\Mail\CampanaMail;
use App\Models\Campana;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Envía la campaña a cada cliente del segmento por los canales elegidos.
 */
class EnviarCampana implements ShouldQueue
{
    use Queueable;

    public function __construct(public Campana $campana) {}

    public function handle(WhatsApp $whatsapp): void
    {
        $c = $this->campana;
        [$titulo, $texto] = Campana::MENSAJES[$c->clave] ?? [$c->nombre, ''];
        $enviados = 0;

        $c->destinatarios()->each(function (User $u) use ($c, $whatsapp, $titulo, $texto, &$enviados) {
            if ($c->usaWhatsApp() && $u->phone) {
                $whatsapp->enviar($u->phone, 'Clínica Huellas · '.$titulo.': '.$texto.' '.route('reservar'));
            }
            if ($c->usaEmail() && $u->marketing_opt_in) {
                Mail::to($u)->queue(new CampanaMail($c, $u));
            }
            $enviados++;
        });

        $c->update(['enviados' => $enviados]);
    }
}
