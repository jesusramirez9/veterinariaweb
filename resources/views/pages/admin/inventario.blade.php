<?php

use App\Models\Lote;
use App\Models\Producto;
use App\Support\Auditoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Inventario')] class extends Component {
    public ?int $productoId = null;

    public ?int $loteId = null;

    public string $cantidad = '1';

    public string $motivo = 'Uso en consulta';

    public const MOTIVOS = ['Uso en consulta', 'Uso en quirófano', 'Uso en hospitalización', 'Producto vencido', 'Merma o rotura'];

    public function updatedProductoId(): void
    {
        $this->loteId = Producto::with('lotes')->find($this->productoId)?->proximoLote()?->id;
    }

    public function registrarSalida(): void
    {
        $this->validate([
            'productoId' => ['required', 'exists:productos,id'],
            'loteId' => ['nullable', Rule::exists('lotes', 'id')->where('producto_id', $this->productoId)],
            'cantidad' => ['required', 'integer', 'min:1', 'max:10000'],
            'motivo' => ['required', Rule::in(self::MOTIVOS)],
        ], [], ['productoId' => 'producto', 'loteId' => 'lote']);

        DB::transaction(function () {
            $p = Producto::lockForUpdate()->findOrFail($this->productoId);
            $lote = $this->loteId ? Lote::lockForUpdate()->findOrFail($this->loteId) : null;
            $cant = (int) $this->cantidad;

            if ($cant > ($lote ? $lote->cantidad : $p->stock)) {
                throw ValidationException::withMessages(['cantidad' => 'No hay suficientes unidades'.($lote ? ' en el lote '.$lote->codigo : '').'.']);
            }

            $p->ajustarStock(-$cant, $this->motivo, null, $lote?->codigo);
            Auditoria::registrar('Inventario', 'Retiró '.$cant.' '.mb_strtolower($p->nombre).($lote ? ' · lote '.$lote->codigo : '').' · '.mb_strtolower($this->motivo), $p);
        });

        $this->reset('cantidad');
        session()->flash('ok', 'Salida registrada.');
    }

    public function with(): array
    {
        $productos = Producto::with('lotes')->orderBy('nombre')->get();
        $sel = $this->productoId ? $productos->firstWhere('id', $this->productoId) : null;

        return [
            'productos' => $productos,
            'lotesSel' => $sel?->lotes->where('cantidad', '>', 0)->sortBy(fn (Lote $l) => $l->vence_en->timestamp ?? PHP_INT_MAX) ?? collect(),
            'motivos' => self::MOTIVOS,
            'kpis' => [
                ['Productos activos', $productos->where('activo', true)->count()],
                ['Bajo stock mínimo', $productos->filter->bajoStock()->count()],
                ['Caducan en 90 días', Lote::where('cantidad', '>', 0)->whereNotNull('vence_en')->whereDate('vence_en', '<=', today()->addDays(90))->count()],
            ],
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <div class="grid grid-cols-[repeat(auto-fit,minmax(180px,1fr))] gap-3.5">
        @foreach ($kpis as [$l, $v]) <x-ui.stat :label="$l" :value="$v" /> @endforeach
    </div>

    <form wire:submit="registrarSalida" class="flex flex-wrap items-end gap-2.5 rounded-xl border border-line bg-white px-[18px] py-3.5">
        <span class="w-full text-[15px] font-semibold">Registrar salida</span>
        <x-ui.select label="Producto" name="productoId" wire:model.live="productoId" class="min-w-56">
            <option value="">Elige un producto…</option>
            @foreach ($productos as $p) <option value="{{ $p->id }}">{{ $p->nombre }} ({{ $p->stock }} u)</option> @endforeach
        </x-ui.select>
        <x-ui.select label="Lote" name="loteId" wire:model="loteId" class="min-w-40">
            <option value="">Automático (vence primero)</option>
            @foreach ($lotesSel as $l) <option value="{{ $l->id }}">{{ $l->codigo }} · {{ $l->cantidad }} u{{ $l->vence_en ? ' · vence '.$l->vence_en->format('m/Y') : '' }}</option> @endforeach
        </x-ui.select>
        <x-ui.input label="Cantidad" name="cantidad" wire:model="cantidad" type="number" min="1" class="w-24" />
        <x-ui.select label="Motivo" name="motivo" wire:model="motivo">
            @foreach ($motivos as $m) <option>{{ $m }}</option> @endforeach
        </x-ui.select>
        <x-ui.button type="submit" variant="secondary">Registrar salida</x-ui.button>
        @if (session('ok')) <span class="text-[13px] text-ok-700">{{ session('ok') }}</span> @endif
    </form>

    <div class="overflow-auto rounded-xl border border-line bg-white">
        <div class="grid min-w-[820px] grid-cols-[minmax(200px,1.6fr)_120px_minmax(160px,1fr)_100px_110px_110px] border-b border-line px-[18px] py-2.5 text-xs uppercase tracking-[.05em] text-muted"><span>Producto</span><span>Categoría</span><span>Stock</span><span>Lote</span><span>Caducidad</span><span>Estado</span></div>
        @foreach ($productos as $p)
            @php
                $pct = $p->stock_minimo ? min(100, $p->stock / ($p->stock_minimo * 2) * 100) : 100;
                $lote = $p->proximoLote();
                $vence = $lote?->vence_en;
                $porVencer = $vence && $vence->lte(today()->addDays(90));
            @endphp
            <div class="grid min-w-[820px] grid-cols-[minmax(200px,1.6fr)_120px_minmax(160px,1fr)_100px_110px_110px] items-center border-b border-line-soft px-[18px] py-3 text-sm" wire:key="p-{{ $p->id }}">
                <span class="font-medium">{{ $p->nombre }}</span><span class="text-muted">{{ $p->categoria }}</span>
                <span class="flex items-center gap-2.5 pr-4"><span class="w-[52px] font-mono text-[13px]">{{ $p->stock }} u</span><span class="h-1.5 flex-1 overflow-hidden rounded-sm bg-line-soft"><span @class(['block h-full', 'bg-bad-500' => $p->bajoStock(), 'bg-brand-300' => ! $p->bajoStock()]) style="width: {{ $pct }}%"></span></span></span>
                <span class="font-mono text-xs text-muted" title="{{ $p->lotes->where('cantidad', '>', 0)->count() }} lote(s) con existencias">{{ $lote?->codigo ?? '—' }}</span>
                <span @class(['text-warn-700' => $porVencer])>{{ $vence?->format('m/Y') ?? '—' }}</span>
                <x-ui.badge :tone="$p->bajoStock() ? 'bad' : ($porVencer ? 'warn' : 'ok')" class="justify-self-start">{{ $p->bajoStock() ? 'Stock bajo' : ($porVencer ? 'Por vencer' : 'Correcto') }}</x-ui.badge>
            </div>
        @endforeach
    </div>
</div>
