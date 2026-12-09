<?php

use App\Support\Cart;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    #[On('cart-updated')]
    public function refresh(): void { unset($this->lines); }

    #[Computed]
    public function lines() { return Cart::lines(); }

    public function change(int $id, int $delta): void
    {
        Cart::set($id, Cart::qty($id) + $delta);
        $this->dispatch('cart-updated');
    }
};
?>

<div x-data="{ open: false }" x-on:open-cart.window="open = true" x-on:keydown.escape.window="open = false">
    <div x-show="open" x-cloak x-transition.opacity x-on:click="open = false" class="fixed inset-0 z-30 flex justify-end bg-ink/35">
        <aside x-on:click.stop class="flex h-full w-full max-w-[400px] flex-col bg-white">
            <div class="flex items-center justify-between border-b border-line px-5 py-[18px]">
                <span class="text-[17px] font-semibold">Tu carrito</span>
                <button x-on:click="open = false" class="text-sm text-muted">Cerrar</button>
            </div>
            <div class="flex flex-1 flex-col overflow-auto px-5 py-2">
                @forelse ($this->lines as $l)
                    <div class="flex items-center gap-3 border-b border-line-soft py-3" wire:key="cart-{{ $l->producto->id }}">
                        <x-ui.placeholder class="size-[52px] flex-none rounded-lg" />
                        <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                            <span class="text-sm font-medium">{{ $l->producto->nombre }}</span>
                            <span class="flex items-center gap-1.5">
                                <button wire:click="change({{ $l->producto->id }}, -1)" class="size-[26px] rounded-md border border-line-2 bg-white">−</button>
                                <span class="w-5 text-center font-mono text-[13px]">{{ $l->cantidad }}</span>
                                <button wire:click="change({{ $l->producto->id }}, 1)" class="size-[26px] rounded-md border border-line-2 bg-white">+</button>
                            </span>
                        </div>
                        <span class="font-mono text-sm">@soles($l->total)</span>
                    </div>
                @empty
                    <x-ui.empty title="Tu carrito está vacío" action="Ir a la tienda" :href="route('tienda')">Agrega alimentos, antiparasitarios o accesorios.</x-ui.empty>
                @endforelse
            </div>
            @if ($this->lines->isNotEmpty())
                <div class="flex flex-col gap-3 border-t border-line px-5 py-[18px]">
                    <div class="flex justify-between text-[17px] font-semibold"><span>Subtotal</span><span class="font-mono">@soles($this->lines->sum('total'))</span></div>
                    <x-ui.button size="lg" :href="route('checkout')">Ir a pagar</x-ui.button>
                    @guest <span class="text-center text-xs text-muted">Puedes pagar como invitado, sin crear cuenta.</span> @endguest
                </div>
            @endif
        </aside>
    </div>
</div>
