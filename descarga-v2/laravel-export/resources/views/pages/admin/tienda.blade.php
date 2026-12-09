<?php

use App\Models\Pedido;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Tienda')] class extends Component {
    public function avanzar(int $id): void
    {
        $p = Pedido::findOrFail($id);
        $p->update(['estado' => $p->estado->siguiente()]);
        // Notificar al cliente por WhatsApp cuando pase a "despachado"
    }

    public function with(): array
    {
        return ['pedidos' => Pedido::with('items')->latest()->limit(30)->get()];
    }
};
?>

<div class="flex flex-col gap-6">
    {{-- TODO: punto de venta en mostrador (ver Panel Veterinario v2.dc.html → Tienda) --}}
    <x-ui.card :padding="false" class="rounded-xl" wire:poll.30s>
        <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-line px-[18px] py-3.5"><span class="text-[15px] font-semibold">Pedidos del portal web</span><span class="text-[13px] text-muted">Se actualiza cada 30 segundos</span></div>
        @forelse ($pedidos as $o)
            @php $tone = ['warn', 'info', 'info', 'ok'][$o->estado->paso()]; @endphp
            <div class="grid grid-cols-[90px_minmax(0,1fr)_110px_auto] items-center gap-3 border-b border-line-soft px-[18px] py-3 text-sm" wire:key="o-{{ $o->id }}">
                <span class="font-mono text-xs">{{ $o->codigo }}</span>
                <span class="flex min-w-0 flex-col"><span class="font-medium">{{ $o->cliente_nombre }} · {{ $o->entrega === 'delivery' ? 'Delivery' : 'Recojo en tienda' }}</span><span class="text-[13px] text-muted">{{ $o->items->map(fn ($i) => $i->cantidad.' × '.$i->nombre)->implode(', ') }} · {{ $o->metodo_pago }}</span></span>
                <span class="font-mono text-[13px]">@soles($o->total)</span>
                <button wire:click="avanzar({{ $o->id }})"><x-ui.badge :tone="$tone">{{ $o->estado->label($o->entrega === 'delivery') }}</x-ui.badge></button>
            </div>
        @empty
            <div class="p-[22px] text-center text-sm text-muted">Aún no hay pedidos web.</div>
        @endforelse
    </x-ui.card>
</div>
