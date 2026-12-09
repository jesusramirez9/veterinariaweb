<?php

use App\Enums\EstadoCita;
use App\Models\Cita;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Vacuna;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Resumen del día')] class extends Component {
    public function avanzar(int $id): void
    {
        $c = Cita::findOrFail($id);
        $c->update(['estado' => $c->estado->siguiente()]);
    }

    public function with(): array
    {
        $hoy = Cita::with(['mascota', 'servicio', 'veterinario'])->whereDate('inicio', today())
            ->where('estado', '!=', EstadoCita::Cancelada)->orderBy('inicio')->get();

        return [
            'citas' => $hoy,
            'kpis' => [
                ['Citas hoy', $hoy->count(), $hoy->where('estado', EstadoCita::Atendida)->count().' atendidas'],
                ['Reservas web por confirmar', Cita::where('estado', EstadoCita::Pendiente)->count(), 'Desde el portal'],
                ['Ventas de hoy', 'S/ '.number_format(Pedido::whereDate('created_at', today())->sum('total'), 2), 'Tienda y portal'],
                ['Vacunas por vencer', Vacuna::whereBetween('refuerzo_en', [today(), today()->addDays(7)])->count(), 'Próximos 7 días'],
            ],
            'bajoStock' => Producto::whereColumn('stock', '<', 'stock_minimo')->limit(3)->get(),
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <div class="grid grid-cols-[repeat(auto-fit,minmax(180px,1fr))] gap-3.5">
        @foreach ($kpis as [$l, $v, $n]) <x-ui.stat :label="$l" :value="$v" :note="$n" /> @endforeach
    </div>
    <div class="grid gap-[18px] xl:grid-cols-2">
        <x-ui.card :padding="false" class="rounded-xl">
            <div class="flex items-center justify-between border-b border-line px-[18px] py-3.5">
                <h2 class="text-[15px] font-semibold">Citas de hoy</h2>
                <a href="{{ route('admin.agenda') }}" wire:navigate class="text-[13px]">Ver agenda</a>
            </div>
            @forelse ($citas as $c)
                <div class="grid grid-cols-[56px_minmax(0,1fr)_auto] items-center gap-3 border-b border-line-soft px-[18px] py-[11px]" wire:key="c-{{ $c->id }}">
                    <span class="font-mono text-[13px] text-muted">{{ $c->inicio->format('H:i') }}</span>
                    <div class="flex min-w-0 flex-col">
                        <span class="text-sm font-medium">{{ $c->mascota->nombre }} <span class="font-normal text-faint">· {{ $c->mascota->especie }}</span></span>
                        <span class="text-[13px] text-muted">{{ $c->servicio->nombre }} · {{ $c->veterinario?->name ?? 'Sin asignar' }}</span>
                    </div>
                    <button wire:click="avanzar({{ $c->id }})" title="Cambiar estado"><x-ui.badge :tone="$c->estado->badge()">{{ $c->estado->label() }}</x-ui.badge></button>
                </div>
            @empty
                <x-ui.empty title="Sin citas para hoy">Las citas agendadas en recepción o desde el portal aparecerán aquí.</x-ui.empty>
            @endforelse
        </x-ui.card>
        <x-ui.card class="rounded-xl p-[18px]">
            <h2 class="text-[15px] font-semibold">Alertas</h2>
            @forelse ($bajoStock as $p)
                <div class="flex items-start gap-2.5 text-sm">
                    <span class="mt-1.5 size-2 flex-none rounded-full bg-bad-500"></span>
                    <div class="flex flex-col"><span class="font-medium">{{ $p->nombre }} bajo mínimo</span><span class="text-[13px] text-muted">{{ $p->stock }} unidades · mínimo {{ $p->stock_minimo }}</span></div>
                </div>
            @empty
                <span class="text-sm text-muted">Sin alertas.</span>
            @endforelse
        </x-ui.card>
    </div>
</div>
