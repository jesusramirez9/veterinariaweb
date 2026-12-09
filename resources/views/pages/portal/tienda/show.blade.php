<?php

use App\Models\Producto;
use App\Support\Cart;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::portal')] class extends Component {
    public Producto $producto;
    public int $qty = 1;

    public function add(): void
    {
        Cart::add($this->producto->id, $this->qty);
        $this->dispatch('cart-updated');
        $this->dispatch('open-cart');
    }

    public function with(): array
    {
        return [
            'relacionados' => Producto::where('id', '!=', $this->producto->id)
                ->orderByRaw('categoria = ? desc', [$this->producto->categoria])->limit(4)->get(),
        ];
    }
};
?>

<div class="flex flex-col gap-7">
    <a href="{{ route('tienda') }}" wire:navigate class="text-sm font-medium">‹ Volver a la tienda</a>
    <div class="flex flex-wrap items-start gap-8">
        <div class="flex flex-[1_1_360px] flex-col gap-2.5">
            <x-ui.placeholder label="foto principal del producto" class="aspect-square rounded-2xl" />
            <div class="grid grid-cols-4 gap-2">@for ($i = 0; $i < 4; $i++)<x-ui.placeholder class="aspect-square rounded-[10px]" />@endfor</div>
        </div>
        <div class="flex flex-[1_1_360px] flex-col gap-4">
            <span class="text-[13px] text-faint">{{ $producto->categoria }}</span>
            <h1 class="text-[30px] font-bold leading-tight tracking-tight">{{ $producto->nombre }}</h1>
            <span class="font-mono text-2xl font-medium">@soles($producto->precio)</span>
            <p class="text-pretty text-[15px] leading-relaxed text-[#4a463f]">{{ $producto->descripcion }}</p>
            <span @class(['text-sm', 'text-ok-700' => $producto->stock > 0, 'text-bad-700' => $producto->stock <= 0])>{{ $producto->stock > 0 ? 'En stock' : 'Agotado' }}</span>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="flex items-center gap-1.5 rounded-[9px] border border-line-2 p-1">
                    <button wire:click="$set('qty', {{ max(1, $qty - 1) }})" class="size-[34px] rounded-[7px] bg-line-soft text-base">−</button>
                    <span class="w-7 text-center font-mono">{{ $qty }}</span>
                    <button wire:click="$set('qty', {{ $qty + 1 }})" class="size-[34px] rounded-[7px] bg-line-soft text-base">+</button>
                </span>
                <x-ui.button size="lg" wire:click="add" :disabled="$producto->stock <= 0">Agregar al carrito</x-ui.button>
            </div>
            <div class="flex flex-col gap-1.5 border-t border-line pt-3.5 text-sm text-ink-3">
                <span>Recojo gratis en sede en 2 horas.</span>
                <span>Delivery en Lima Metropolitana: @soles(config('clinica.envio_delivery')), de 24 a 48 horas.</span>
            </div>
        </div>
    </div>
    <section class="flex flex-col gap-3.5">
        <h2 class="text-xl font-semibold">También te puede interesar</h2>
        <div class="grid grid-cols-[repeat(auto-fill,minmax(200px,1fr))] gap-3.5">
            @foreach ($relacionados as $r)
                <a href="{{ route('tienda.show', $r) }}" wire:navigate class="flex flex-col gap-2 rounded-[14px] border border-line bg-white p-3 text-ink no-underline hover:text-ink hover:no-underline">
                    <x-ui.placeholder label="foto" class="aspect-[4/3] rounded-[10px]" />
                    <span class="text-sm font-medium">{{ $r->nombre }}</span>
                    <span class="font-mono text-sm">@soles($r->precio)</span>
                </a>
            @endforeach
        </div>
    </section>
</div>
