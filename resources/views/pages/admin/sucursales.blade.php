<?php

use App\Enums\EstadoCita;
use App\Models\Caja;
use App\Models\Cita;
use App\Models\MovimientoCaja;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Support\SucursalActiva;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Sucursales')] class extends Component {
    public function cambiar(int $id): void
    {
        SucursalActiva::cambiar(Sucursal::findOrFail($id)->id);
    }

    public function with(): array
    {
        $mes = [now()->startOfMonth(), now()->endOfMonth()];
        $bajoStock = Producto::where('activo', true)->whereColumn('stock', '<', 'stock_minimo')->count(); // inventario compartido

        return [
            'activa' => SucursalActiva::id(),
            'sucursales' => Sucursal::orderBy('id')->get()->map(fn (Sucursal $s) => (object) [
                'id' => $s->id,
                'nombre' => $s->nombre,
                'direccion' => $s->direccion,
                'citas' => Cita::where('sucursal_id', $s->id)->whereDate('inicio', today())->where('estado', '!=', EstadoCita::Cancelada)->count(),
                'ingresos' => (float) MovimientoCaja::whereIn('caja_id', Caja::where('sucursal_id', $s->id)->select('id'))->whereNotNull('comprobante_id')->whereBetween('created_at', $mes)->sum('monto')
                    + (float) MovimientoCaja::whereIn('caja_id', Caja::where('sucursal_id', $s->id)->select('id'))->whereNull('comprobante_id')->where('monto', '>', 0)->where('descripcion', '!=', 'Apertura de caja')->whereBetween('created_at', $mes)->sum('monto'),
                'bajo' => $bajoStock,
            ]),
        ];
    }
};
?>

<div class="grid grid-cols-[repeat(auto-fill,minmax(280px,1fr))] gap-3.5">
    @foreach ($sucursales as $b)
        <div @class(['flex flex-col gap-3.5 rounded-xl border-[1.5px] bg-white p-[18px]', 'border-brand-500' => $b->id === $activa, 'border-line' => $b->id !== $activa]) wire:key="s-{{ $b->id }}">
            <div class="flex items-start justify-between gap-2">
                <div class="flex flex-col"><span class="text-base font-semibold">{{ $b->nombre }}</span><span class="text-[13px] text-muted">{{ $b->direccion }}</span></div>
                @if ($b->id === $activa) <x-ui.badge tone="ok">Activa</x-ui.badge> @endif
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div class="flex flex-col"><span class="text-[11px] text-faint">Citas hoy</span><span class="text-lg font-semibold">{{ $b->citas }}</span></div>
                <div class="flex flex-col"><span class="text-[11px] text-faint">Ingresos mes</span><span class="text-lg font-semibold">S/ {{ number_format($b->ingresos, 0) }}</span></div>
                <div class="flex flex-col"><span class="text-[11px] text-faint">Stock bajo</span><span class="text-lg font-semibold">{{ $b->bajo }}</span></div>
            </div>
            @if ($b->id !== $activa)
                <x-ui.button variant="secondary" size="sm" wire:click="cambiar({{ $b->id }})">Cambiar a esta sucursal</x-ui.button>
            @endif
        </div>
    @endforeach
</div>
