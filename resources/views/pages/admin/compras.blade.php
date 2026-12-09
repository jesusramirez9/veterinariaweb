<?php

use App\Enums\EstadoCompra;
use App\Models\OrdenCompra;
use App\Support\Auditoria;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Compras y proveedores')] class extends Component {
    public function recibir(int $id): void
    {
        DB::transaction(function () use ($id) {
            $oc = OrdenCompra::with('items.producto')->lockForUpdate()->findOrFail($id);
            abort_unless($oc->estado === EstadoCompra::EnCamino, 422, 'Solo se reciben órdenes en camino.');

            foreach ($oc->items as $item) {
                $item->producto?->ajustarStock($item->cantidad, 'Compra recibida', $oc->codigo, $item->lote ?? $oc->codigo, $item->vence_en);
            }
            $oc->update(['estado' => EstadoCompra::Recibida, 'recibida_at' => now()]);
            Auditoria::registrar('Inventario', 'Recibió la orden '.$oc->codigo.' de '.$oc->proveedor?->nombre, $oc);
        });
    }

    public function with(): array
    {
        return ['ordenes' => OrdenCompra::with(['proveedor', 'items'])->latest('codigo')->get()];
    }
};
?>

<div class="overflow-x-auto rounded-xl border border-line bg-white">
    <div class="grid min-w-[820px] grid-cols-[100px_minmax(160px,1fr)_minmax(180px,1.4fr)_110px_100px_120px] border-b border-line px-[18px] py-2.5 text-xs uppercase tracking-wider text-muted"><span>Orden</span><span>Proveedor</span><span>Productos</span><span>Total</span><span>Entrega</span><span>Estado</span></div>
    @foreach ($ordenes as $o)
        <div class="grid min-w-[820px] grid-cols-[100px_minmax(160px,1fr)_minmax(180px,1.4fr)_110px_100px_120px] items-center border-b border-line-soft px-[18px] py-3 text-sm" wire:key="o-{{ $o->id }}">
            <span class="font-mono text-xs">{{ $o->codigo }}</span>
            <span>{{ $o->proveedor->nombre }}</span>
            <span class="text-[13px] text-muted">{{ $o->items->map(fn ($i) => $i->cantidad > 1 ? $i->descripcion.' ×'.$i->cantidad : $i->descripcion)->implode(', ') }}</span>
            <span class="font-mono text-[13px]">@soles($o->total)</span>
            <span class="text-[13px]">{{ $o->entrega_en->translatedFormat('d M') }}</span>
            <span class="flex">
                @if ($o->estado === \App\Enums\EstadoCompra::EnCamino)
                    <x-ui.button size="sm" class="rounded-[7px] px-2.5 py-[5px] text-xs" wire:click="recibir({{ $o->id }})">Recibir</x-ui.button>
                @else
                    <x-ui.badge :tone="$o->estado === \App\Enums\EstadoCompra::Recibida ? 'ok' : 'info'">{{ $o->estado->label() }}</x-ui.badge>
                @endif
            </span>
        </div>
    @endforeach
</div>
