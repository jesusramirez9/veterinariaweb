<?php

use App\Models\Producto;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Inventario')] class extends Component {
    public function with(): array
    {
        $productos = Producto::orderBy('nombre')->get();

        return [
            'productos' => $productos,
            'kpis' => [
                ['Productos activos', $productos->where('activo', true)->count()],
                ['Bajo stock mínimo', $productos->filter->bajoStock()->count()],
                ['Caducan en 90 días', $productos->filter(fn ($p) => $p->vence_en?->lte(now()->addDays(90)))->count()],
            ],
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <div class="grid grid-cols-[repeat(auto-fit,minmax(180px,1fr))] gap-3.5">
        @foreach ($kpis as [$l, $v]) <x-ui.stat :label="$l" :value="$v" /> @endforeach
    </div>
    <div class="overflow-auto rounded-xl border border-line bg-white">
        <div class="grid min-w-[820px] grid-cols-[minmax(200px,1.6fr)_120px_minmax(160px,1fr)_100px_110px_110px] border-b border-line px-[18px] py-2.5 text-xs uppercase tracking-[.05em] text-muted"><span>Producto</span><span>Categoría</span><span>Stock</span><span>Lote</span><span>Caducidad</span><span>Estado</span></div>
        @foreach ($productos as $p)
            @php $pct = $p->stock_minimo ? min(100, $p->stock / ($p->stock_minimo * 2) * 100) : 100; @endphp
            <div class="grid min-w-[820px] grid-cols-[minmax(200px,1.6fr)_120px_minmax(160px,1fr)_100px_110px_110px] items-center border-b border-line-soft px-[18px] py-3 text-sm">
                <span class="font-medium">{{ $p->nombre }}</span><span class="text-muted">{{ $p->categoria }}</span>
                <span class="flex items-center gap-2.5 pr-4"><span class="w-[52px] font-mono text-[13px]">{{ $p->stock }} u</span><span class="h-1.5 flex-1 overflow-hidden rounded-sm bg-line-soft"><span @class(['block h-full', 'bg-bad-500' => $p->bajoStock(), 'bg-brand-300' => ! $p->bajoStock()]) style="width: {{ $pct }}%"></span></span></span>
                <span class="font-mono text-xs text-muted">{{ $p->lote ?? '—' }}</span><span>{{ $p->vence_en?->format('m/Y') ?? '—' }}</span>
                <x-ui.badge :tone="$p->bajoStock() ? 'bad' : 'ok'" class="justify-self-start">{{ $p->bajoStock() ? 'Stock bajo' : 'Correcto' }}</x-ui.badge>
            </div>
        @endforeach
    </div>
</div>
