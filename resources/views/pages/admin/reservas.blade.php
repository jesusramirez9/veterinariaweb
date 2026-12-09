<?php

use App\Enums\EstadoCita;
use App\Models\Cita;
use App\Notifications\CitaConfirmada;
use App\Support\Auditoria;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Reservas online')] class extends Component {
    public function aceptar(int $id): void
    {
        $cita = Cita::with('mascota.user')->where('estado', EstadoCita::Pendiente)->findOrFail($id);
        $cita->update(['estado' => EstadoCita::Programada]);
        $cita->mascota->user->notify(new CitaConfirmada($cita));
        Auditoria::registrar('Agenda', 'Confirmó la reserva web de '.$cita->mascota->nombre.' para el '.$cita->inicio->translatedFormat('d M H:i'), $cita);
    }

    public function rechazar(int $id): void
    {
        Cita::findOrFail($id)->update(['estado' => EstadoCita::Cancelada]);
    }

    public function with(): array
    {
        return ['reservas' => Cita::with(['mascota.user', 'servicio', 'sucursal'])->where('canal', 'web')
            ->where('created_at', '>=', now()->subDays(14))->latest()->get()];
    }
};
?>

<div class="flex flex-col gap-6">
    <div class="overflow-hidden rounded-xl border border-line bg-white" wire:poll.30s>
        @forelse ($reservas as $r)
            <div class="grid grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_110px_auto] items-center gap-3.5 border-b border-line-soft px-[18px] py-3.5 text-sm" wire:key="r-{{ $r->id }}">
                <div class="flex min-w-0 flex-col"><span class="font-medium">{{ $r->mascota->nombre }} <span class="font-normal text-faint">· {{ $r->mascota->user->name }}</span></span><span class="text-[13px] text-muted">{{ $r->servicio->nombre }}{{ $r->motivo ? ' · '.$r->motivo : '' }}</span></div>
                <span class="text-[13px]">{{ $r->inicio->locale('es')->isoFormat('ddd D MMM · HH:mm') }} · {{ $r->lugar() }}</span>
                <x-ui.badge>Portal web</x-ui.badge>
                <div class="flex justify-end gap-1.5">
                    @if ($r->estado === \App\Enums\EstadoCita::Pendiente)
                        <x-ui.button size="sm" wire:click="aceptar({{ $r->id }})">Aceptar</x-ui.button>
                        <x-ui.button size="sm" variant="secondary" wire:click="rechazar({{ $r->id }})">Rechazar</x-ui.button>
                    @else
                        <x-ui.badge :tone="$r->estado->badge()">{{ $r->estado === \App\Enums\EstadoCita::Cancelada ? 'Rechazada' : 'Aceptada' }}</x-ui.badge>
                    @endif
                </div>
            </div>
        @empty
            <x-ui.empty title="Sin reservas web">Las reservas hechas desde el portal del cliente aparecerán aquí para confirmarlas.</x-ui.empty>
        @endforelse
    </div>
</div>
