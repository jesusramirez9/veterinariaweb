<?php

use App\Enums\EstadoPedido;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Mis pedidos')] class extends Component {
    public function with(): array
    {
        return ['pedidos' => auth()->user()->pedidos()->with('items')->latest()->get()];
    }
};
?>

<x-layouts::cuenta>
    <h1 class="text-[26px] font-bold tracking-tight">Mis pedidos</h1>
    @forelse ($pedidos as $p)
        <x-ui.card class="p-[18px]" wire:key="p-{{ $p->id }}">
            <div class="flex flex-wrap justify-between gap-3">
                <span class="flex flex-col"><span class="text-[15px] font-semibold">Pedido {{ $p->codigo }}</span><span class="text-[13px] text-muted">{{ $p->created_at->locale('es')->isoFormat('D MMM YYYY') }} · {{ $p->items->map(fn ($i) => $i->cantidad.' × '.$i->nombre)->implode(', ') }}</span></span>
                <span class="font-mono text-[15px] font-medium">@soles($p->total)</span>
            </div>
            <div class="grid grid-cols-4 gap-1.5">
                @foreach (EstadoPedido::cases() as $e)
                    <div class="flex flex-col gap-1.5">
                        <span @class(['h-1 rounded-sm', 'bg-brand-500' => $e->paso() <= $p->estado->paso(), 'bg-line' => $e->paso() > $p->estado->paso()])></span>
                        <span @class(['text-xs', 'text-ink' => $e->paso() <= $p->estado->paso(), 'text-faint' => $e->paso() > $p->estado->paso()])>{{ $e->label($p->entrega === 'delivery') }}</span>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @empty
        <x-ui.empty title="Aún no tienes pedidos" action="Ir a la tienda" :href="route('tienda')">Compra alimentos, antiparasitarios y accesorios con recojo gratis en tienda.</x-ui.empty>
    @endforelse
</x-layouts::cuenta>
