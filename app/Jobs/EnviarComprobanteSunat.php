<?php

namespace App\Jobs;

use App\Contracts\FacturacionElectronica;
use App\Enums\EstadoSunat;
use App\Models\Comprobante;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class EnviarComprobanteSunat implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Comprobante $comprobante)
    {
        $this->afterCommit();
    }

    public function handle(FacturacionElectronica $ose): void
    {
        $c = $this->comprobante;
        if ($c->estado_sunat === EstadoSunat::Aceptado) {
            return;
        }

        $r = $ose->enviar($c);
        $c->update(['estado_sunat' => $r->estado, 'sunat_mensaje' => $r->mensaje, 'cdr' => $r->cdr, 'enviado_at' => now()]);
    }
}
