<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Comprobantes')] class extends Component {
    public function with(): array
    {
        return ['comprobantes' => auth()->user()->comprobantes()->latest()->latest('id')->get()];
    }
};
?>

<x-layouts::cuenta>
    <h1 class="text-[26px] font-bold tracking-tight">Comprobantes</h1>
    <div class="overflow-hidden rounded-[14px] border border-line bg-white">
        @forelse ($comprobantes as $r)
            <div class="grid grid-cols-[minmax(0,1fr)_110px_auto] items-center gap-3 border-b border-line-soft px-[18px] py-3.5 text-sm" wire:key="r-{{ $r->id }}">
                <span class="flex flex-col"><span class="font-medium">{{ $r->tipoLabel() }} {{ $r->folio() }}</span><span class="text-[13px] text-muted">{{ $r->created_at->isoFormat('D MMM YYYY') }} · {{ $r->concepto }}</span></span>
                <span class="font-mono text-[13px]">@soles($r->total)</span>
                <div class="flex gap-1.5">
                    <a href="{{ route('comprobantes.descargar', [$r, 'pdf']) }}" class="whitespace-nowrap rounded-[7px] border border-line-2 bg-white px-2.5 py-1.5 text-xs text-ink no-underline">PDF</a>
                    <a href="{{ route('comprobantes.descargar', [$r, 'xml']) }}" class="whitespace-nowrap rounded-[7px] border border-line-2 bg-white px-2.5 py-1.5 text-xs text-ink no-underline">XML</a>
                </div>
            </div>
        @empty
            <x-ui.empty title="Aún no tienes comprobantes">Aquí aparecerán tus boletas y facturas electrónicas.</x-ui.empty>
        @endforelse
    </div>
</x-layouts::cuenta>
