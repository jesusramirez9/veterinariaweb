<?php

namespace App\Notifications\Channels;

use App\Contracts\WhatsApp;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Canal de notificaciones por WhatsApp Business (ver App\Contracts\WhatsApp).
 * La notificación debe definir toWhatsApp($notifiable): string; se envía al celular del cliente.
 */
class WhatsAppChannel
{
    public function __construct(private WhatsApp $whatsapp) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if ($notifiable instanceof User && $notifiable->phone && method_exists($notification, 'toWhatsApp')) {
            $this->whatsapp->enviar($notifiable->phone, $notification->toWhatsApp($notifiable));
        }
    }
}
