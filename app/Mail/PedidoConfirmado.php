<?php

namespace App\Mail;

use App\Models\Pedido;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PedidoConfirmado extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Pedido $pedido)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pedido '.$this->pedido->codigo.' confirmado');
    }

    public function content(): Content
    {
        $p = $this->pedido->loadMissing('items', 'sucursal', 'comprobante');
        $listo = $p->entrega === 'delivery' ? 'cuando salga a reparto' : 'cuando esté listo para recoger';
        $c = $p->comprobante;

        return new Content(view: 'mail.huellas', with: [
            'title' => 'Recibimos tu pedido',
            'intro' => 'Te avisaremos por WhatsApp '.$listo.'.'.($c ? ' Adjuntamos tu '.mb_strtolower($c->tipoLabel()).' electrónica.' : ''),
            'rows' => [
                ['Pedido', $p->codigo],
                ['Productos', $p->items->map(fn ($i) => $i->cantidad.' × '.$i->nombre)->implode(' · ')],
                ['Entrega', $p->entrega === 'delivery' ? 'Delivery · '.$p->direccion : 'Recojo en sede '.$p->sucursal?->nombre],
                ['Pago', $p->metodo_pago],
                ['Total', 'S/ '.number_format((float) $p->total, 2)],
            ],
            'cta' => 'Seguir mi pedido',
            'url' => $p->user_id ? route('cuenta.pedidos') : route('tienda'),
            'note' => $c ? $c->tipoLabel().' '.$c->folio().' adjunta en PDF y XML.' : 'Pagas al recoger en tienda; ahí te entregamos tu comprobante.',
        ]);
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        $c = $this->pedido->comprobante;
        if (! $c) {
            return [];
        }

        return [
            Attachment::fromData(fn () => Pdf::loadView('pdf.comprobante', ['c' => $c->load('items')])->output(), $c->folio().'.pdf')->withMime('application/pdf'),
            Attachment::fromData(fn () => (string) $c->xml, $c->folio().'.xml')->withMime('application/xml'),
        ];
    }
}
