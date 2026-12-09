<?php

use App\Enums\EstadoCita;
use App\Models\Cita;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Mi plan de salud')] class extends Component {
    public function with(): array
    {
        $suscripciones = auth()->user()->suscripciones()->with('plan', 'mascota')->where('estado', 'activa')->latest()->get();

        return [
            'suscripciones' => $suscripciones->map(function ($s) {
                $usadas = Cita::where('mascota_id', $s->mascota_id)->where('inicio', '>=', $s->inicio)
                    ->whereIn('estado', [EstadoCita::Atendida, EstadoCita::Programada, EstadoCita::EnEspera, EstadoCita::EnConsulta])
                    ->whereHas('servicio', fn ($q) => $q->where('nombre', 'like', 'Consulta%'))->count();
                $incluidas = $s->plan->incluye['consultas'] ?? null;

                return (object) [
                    's' => $s,
                    'uso' => [
                        ['Consultas incluidas', $incluidas ? $usadas.' de '.$incluidas : $usadas.' · ilimitadas', $incluidas ? min(100, round($usadas / $incluidas * 100)) : 100],
                        ['Descuento en tienda', 'Activo · '.($s->plan->incluye['descuento'] ?? 0).' %', 100],
                    ],
                ];
            }),
        ];
    }
};
?>

<x-layouts::cuenta>
    <h1 class="text-[26px] font-bold tracking-tight">Mi plan de salud</h1>
    @if (session('ok')) <x-ui.alert tone="ok">{{ session('ok') }}</x-ui.alert> @endif
    @forelse ($suscripciones as $x)
        <x-ui.card class="gap-3.5" wire:key="s-{{ $x->s->id }}">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <span class="flex flex-col gap-[3px]"><span class="text-xl font-bold">{{ $x->s->plan->nombre }} · {{ $x->s->mascota->nombre }}</span><span class="text-sm text-muted">Próximo cobro: {{ $x->s->proximo_cobro->isoFormat('D MMM YYYY') }} · @soles($x->s->plan->precio)</span></span>
                <x-ui.badge tone="ok">Activo</x-ui.badge>
            </div>
            @foreach ($x->uso as [$nombre, $label, $pct])
                <div class="flex flex-col gap-1.5 text-sm">
                    <div class="flex justify-between"><span>{{ $nombre }}</span><span class="font-mono text-[13px] text-muted">{{ $label }}</span></div>
                    <div class="h-1.5 overflow-hidden rounded-[3px] bg-line-soft"><div class="h-full bg-brand-300" style="width: {{ $pct }}%"></div></div>
                </div>
            @endforeach
            <form method="POST" action="{{ route('suscripciones.cancelar', $x->s) }}" onsubmit="return confirm('¿Cancelar el plan? No se harán más cobros.')">
                @csrf @method('DELETE')
                <x-ui.button type="submit" variant="secondary">Cancelar plan</x-ui.button>
            </form>
        </x-ui.card>
    @empty
        <x-ui.empty title="No tienes un plan activo" action="Ver planes" :href="route('planes')">Con un plan de salud pagas una cuota mensual y tienes vacunas, consultas y descuentos incluidos.</x-ui.empty>
    @endforelse
</x-layouts::cuenta>
