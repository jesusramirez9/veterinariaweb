<?php

use App\Enums\EstadoCita;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Mis citas')] class extends Component {
    public function cancelar(int $id): void
    {
        $cita = auth()->user()->citas()->findOrFail($id);
        abort_unless($cita->estado->activa() && $cita->inicio->gt(now()->addHours(4)), 403);
        $cita->update(['estado' => EstadoCita::Cancelada]);
    }

    public function with(): array
    {
        return ['citas' => auth()->user()->citas()->with(['servicio', 'sucursal', 'mascota'])->orderByDesc('inicio')->get()];
    }
};
?>

<x-layouts::cuenta>
    <div class="flex flex-wrap items-center justify-between gap-3"><h1 class="text-[26px] font-bold tracking-tight">Mis citas</h1><x-ui.button :href="route('reservar')">+ Nueva cita</x-ui.button></div>
    <div class="flex flex-col gap-2.5">
        @forelse ($citas as $c)
            <div class="flex flex-wrap items-center justify-between gap-3.5 rounded-[14px] border border-line bg-white px-[18px] py-4" wire:key="c-{{ $c->id }}">
                <div class="flex items-center gap-4">
                    <div class="flex w-14 flex-none flex-col items-center rounded-[10px] bg-[#f7f5f1] py-1.5"><span class="text-[11px] uppercase text-muted">{{ $c->inicio->locale('es')->isoFormat('MMM') }}</span><span class="text-[22px] font-bold">{{ $c->inicio->format('d') }}</span></div>
                    <div class="flex flex-col gap-0.5"><span class="text-[15px] font-semibold">{{ $c->servicio->nombre }} · {{ $c->mascota->nombre }}</span><span class="text-[13px] text-muted">{{ $c->inicio->format('H:i') }} · {{ $c->lugar() }}</span></div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.badge :tone="$c->estado->badge()">{{ $c->estado->label() }}</x-ui.badge>
                    @if ($c->estado->activa())
                        @if ($c->servicio->es_teleconsulta)
                            {{-- TODO: sala de video (Daily/Twilio). Activa 10 min antes. --}}
                            <x-ui.button size="sm" :disabled="$c->inicio->gt(now()->addMinutes(10))">Entrar a la videollamada</x-ui.button>
                        @endif
                        <x-ui.button variant="secondary" size="sm" :href="route('reservar', ['cita' => $c->id])">Reprogramar</x-ui.button>
                        <x-ui.button variant="secondary" size="sm" wire:click="cancelar({{ $c->id }})" wire:confirm="¿Cancelar esta cita?">Cancelar</x-ui.button>
                    @endif
                </div>
            </div>
        @empty
            <x-ui.empty title="No tienes citas" action="Reservar cita" :href="route('reservar')">Reserva consultas, vacunas, baños o teleconsultas en línea.</x-ui.empty>
        @endforelse
    </div>
</x-layouts::cuenta>
