<?php

use App\Models\Hospitalizacion;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Hospitalización')] class extends Component {
    public function with(): array
    {
        return ['internados' => Hospitalizacion::with('mascota')->whereNull('alta_at')->orderBy('jaula')->get()];
    }
};
?>

<div class="grid grid-cols-[repeat(auto-fill,minmax(280px,1fr))] gap-3.5" wire:poll.60s>
    @forelse ($internados as $h)
        @php $ing = $h->ingreso_at; @endphp
        <div class="flex flex-col gap-3 rounded-xl border border-line bg-white px-[18px] py-4" wire:key="h-{{ $h->id }}">
            <div class="flex items-center justify-between"><span class="font-mono text-xs text-muted">Jaula {{ $h->jaula }}</span><x-ui.badge :tone="$h->estado->badge()">{{ $h->estado->label() }}</x-ui.badge></div>
            <div class="flex flex-col"><a href="{{ route('admin.pacientes.show', $h->mascota) }}" wire:navigate class="text-base font-semibold text-ink no-underline">{{ $h->mascota->nombre }} · {{ $h->mascota->especie }}</a><span class="text-[13px] text-muted">{{ $h->diagnostico }}</span></div>
            <div class="grid grid-cols-3 gap-2 text-[13px]">
                <div class="flex flex-col"><span class="text-[11px] text-faint">Temp.</span><span class="font-mono">{{ $h->temperatura ? number_format((float) $h->temperatura, 1).' °C' : '—' }}</span></div>
                <div class="flex flex-col"><span class="text-[11px] text-faint">FC</span><span class="font-mono">{{ $h->frecuencia_cardiaca ?? '—' }}</span></div>
                <div class="flex flex-col"><span class="text-[11px] text-faint">Ingreso</span><span>{{ $ing->isToday() ? 'Hoy' : ($ing->isYesterday() ? 'Ayer' : $ing->translatedFormat('d M')) }}</span></div>
            </div>
            <div class="flex justify-between gap-2 rounded-lg bg-[#f7f5f1] px-3 py-2.5 text-[13px]"><span>{{ $h->medicacion ?? 'Sin medicación' }}</span><span class="font-mono font-medium">{{ $h->medicacion_hora ? substr($h->medicacion_hora, 0, 5) : '—' }}</span></div>
        </div>
    @empty
        <x-ui.card class="col-span-full"><x-ui.empty title="Sin pacientes internados">Las jaulas están libres.</x-ui.empty></x-ui.card>
    @endforelse
</div>
