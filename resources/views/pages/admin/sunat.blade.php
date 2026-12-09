<?php

use App\Enums\EstadoSunat;
use App\Jobs\EnviarComprobanteSunat;
use App\Models\Comprobante;
use App\Support\Auditoria;
use App\Support\XmlComprobante;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Comprobantes SUNAT')] class extends Component {
    public function reenviar(): void
    {
        $pendientes = Comprobante::with('items')->where('estado_sunat', '!=', EstadoSunat::Aceptado)->get();

        foreach ($pendientes as $c) {
            if (! $c->xml || $c->estado_sunat === EstadoSunat::Rechazado) {
                $c->update(['xml' => XmlComprobante::generar($c)]); // se regenera tras corregir los datos
            }
            EnviarComprobanteSunat::dispatchSync($c);
        }

        Auditoria::registrar('Ventas', 'Reenvió '.$pendientes->count().' comprobantes a SUNAT');
        session()->flash('ok', $pendientes->count() ? 'Se reenviaron '.$pendientes->count().' comprobantes a SUNAT.' : 'No hay comprobantes pendientes.');
    }

    public function with(): array
    {
        return [
            'kpis' => [
                ['Emitidos hoy', Comprobante::whereDate('created_at', today())->count()],
                ['Aceptados', Comprobante::where('estado_sunat', EstadoSunat::Aceptado)->count()],
                ['Pendientes / rechazados', Comprobante::where('estado_sunat', '!=', EstadoSunat::Aceptado)->count()],
            ],
            'comprobantes' => Comprobante::latest()->latest('id')->limit(60)->get(),
        ];
    }
};
?>

<div class="flex flex-col gap-[18px]">
    <div class="flex flex-wrap items-stretch gap-3.5">
        @foreach ($kpis as [$l, $v])
            <div class="flex flex-[1_1_160px] flex-col gap-1 rounded-xl border border-line bg-white px-[18px] py-3.5"><span class="text-[13px] text-muted">{{ $l }}</span><span class="text-2xl font-semibold">{{ $v }}</span></div>
        @endforeach
        <button wire:click="reenviar" wire:loading.attr="disabled" class="min-h-12 flex-none cursor-pointer rounded-xl bg-brand-500 px-[18px] text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-50">Reenviar pendientes a SUNAT</button>
    </div>
    @if (session('ok')) <x-ui.alert tone="ok">{{ session('ok') }}</x-ui.alert> @endif
    <div class="overflow-x-auto rounded-xl border border-line bg-white">
        <div class="grid min-w-[880px] grid-cols-[120px_90px_minmax(160px,1fr)_130px_110px_120px_120px] border-b border-line px-[18px] py-2.5 text-xs uppercase tracking-wider text-muted"><span>Comprobante</span><span>Tipo</span><span>Cliente</span><span>DNI / RUC</span><span>Total</span><span>SUNAT</span><span>Archivos</span></div>
        @foreach ($comprobantes as $c)
            <div class="grid min-w-[880px] grid-cols-[120px_90px_minmax(160px,1fr)_130px_110px_120px_120px] items-center border-b border-line-soft px-[18px] py-3 text-sm" wire:key="c-{{ $c->id }}">
                <span class="font-mono text-xs">{{ $c->folio() }}</span>
                <span class="text-muted">{{ $c->tipoLabel() }}</span>
                <span>{{ $c->cliente_nombre }}</span>
                <span class="font-mono text-xs text-muted">{{ $c->cliente_documento }}</span>
                <span class="font-mono text-[13px]">@soles($c->total)</span>
                <x-ui.badge :tone="$c->estado_sunat->badge()" class="justify-self-start" :title="$c->sunat_mensaje">{{ $c->estado_sunat->label() }}</x-ui.badge>
                <span class="flex gap-2 font-mono text-xs">
                    <a href="{{ route('comprobantes.descargar', [$c, 'pdf']) }}">PDF</a>
                    <a href="{{ route('comprobantes.descargar', [$c, 'xml']) }}">XML</a>
                    @if ($c->cdr) <a href="{{ route('comprobantes.descargar', [$c, 'cdr']) }}">CDR</a> @endif
                </span>
            </div>
        @endforeach
    </div>
</div>
