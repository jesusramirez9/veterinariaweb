<?php

use App\Support\Cart;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {
    public int $count = 0;

    public function mount(): void { $this->count = Cart::count(); }

    #[On('cart-updated')]
    public function refresh(): void { $this->count = Cart::count(); }
};
?>

<button type="button" x-on:click="$dispatch('open-cart')" class="flex items-center gap-1.5 whitespace-nowrap rounded-lg border border-line-2 bg-white px-3 py-2 text-sm">
    Carrito
    @if ($count)
        <span class="grid h-5 min-w-5 place-items-center rounded-full bg-brand-500 px-1.5 text-xs font-semibold text-white">{{ $count }}</span>
    @endif
</button>
