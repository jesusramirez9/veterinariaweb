<?php

use App\Models\Producto;
use App\Support\Cart;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Tienda')] class extends Component {
    #[Url(as: 'categoria')]
    public string $cat = 'Todos';

    #[Url(as: 'q')]
    public string $q = '';

    public function add(int $id): void
    {
        Cart::add($id);
        $this->dispatch('cart-updated');
    }

    public function with(): array
    {
        return [
            'cats' => ['Todos', 'Alimentos', 'Antiparasitarios', 'Higiene', 'Accesorios', 'Juguetes'],
            'productos' => Producto::where('activo', true)
                ->when($this->cat !== 'Todos', fn ($q) => $q->where('categoria', $this->cat))
                ->when(trim($this->q), fn ($q, $t) => $q->where('nombre', 'like', "%{$t}%"))
                ->orderBy('nombre')->get(),
            'carrito' => Cart::raw(),
        ];
    }
};
?>

<div class="flex flex-col gap-7">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1.5">
            <h1 class="text-[30px] font-bold tracking-tight">Tienda</h1>
            <span class="text-sm text-ink-3">Recojo gratis en sucursal o delivery en Lima Metropolitana.</span>
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
            <input wire:model.live.debounce.300ms="q" placeholder="Buscar producto…" class="w-[200px] rounded-full border border-line-2 bg-white px-3 py-2 text-[13px] outline-none">
            @foreach ($cats as $c)
                <button wire:click="$set('cat', '{{ $c }}')" @class(['whitespace-nowrap rounded-full border border-line-2 px-[13px] py-[7px] text-[13px]', 'bg-ink text-white' => $cat === $c, 'bg-white' => $cat !== $c])>{{ $c }}</button>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-[repeat(auto-fill,minmax(200px,1fr))] gap-4">
        @foreach ($productos as $p)
            <div class="flex flex-col gap-2.5 rounded-[14px] border border-line bg-white p-3" wire:key="p-{{ $p->id }}">
                <a href="{{ route('tienda.show', $p) }}" wire:navigate class="flex flex-col gap-2.5 text-ink no-underline hover:text-ink hover:no-underline">
                    <x-ui.placeholder label="foto del producto" class="aspect-square rounded-[10px]" />
                    <div class="flex flex-col gap-0.5 px-1"><span class="text-xs text-faint">{{ $p->categoria }}</span><span class="text-[15px] font-medium leading-snug">{{ $p->nombre }}</span></div>
                </a>
                <div class="mt-auto flex flex-wrap items-center justify-between gap-2 px-1 pb-1">
                    <span class="whitespace-nowrap font-mono text-[15px] font-medium">@soles($p->precio)</span>
                    @if ($n = $carrito[$p->id] ?? 0)
                        <button wire:click="add({{ $p->id }})" class="whitespace-nowrap rounded-lg bg-brand-50 px-3 py-[7px] text-[13px] font-semibold text-brand-700">✓ {{ $n }} en carrito</button>
                    @else
                        <button wire:click="add({{ $p->id }})" class="whitespace-nowrap rounded-lg bg-brand-500 px-3 py-[7px] text-[13px] font-semibold text-white">Agregar</button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    @if ($productos->isEmpty())
        <x-ui.empty title="No encontramos productos">Prueba con otra palabra o revisa otra categoría.</x-ui.empty>
    @endif
</div>
