<?php

namespace App\Mail;

use App\Models\Campana;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CampanaMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Campana $campana, public User $cliente) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->campana->nombre);
    }

    public function content(): Content
    {
        [$titulo, $texto, $cta] = Campana::MENSAJES[$this->campana->clave] ?? [$this->campana->nombre, '', 'Reservar cita'];

        return new Content(view: 'mail.huellas', with: [
            'title' => $titulo.', '.str($this->cliente->name)->before(' '),
            'intro' => $texto,
            'cta' => $cta,
            'url' => route('reservar'),
            'note' => 'Si tienes dudas, escríbenos por WhatsApp al '.config('clinica.empresa.whatsapp').'.',
        ]);
    }
}
