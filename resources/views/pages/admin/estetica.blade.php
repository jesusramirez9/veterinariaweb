<?php

use App\Contracts\WhatsApp;
use App\Models\EstanciaGuarderia;
use App\Models\TurnoEstetica;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Peluquería y guardería')] class extends Component {
    public function avanzar(int $id, WhatsApp $whatsapp): void
    {
        $t = TurnoEstetica::with('mascota.user')->findOrFail($id);
        if ($t->etapa >= count(TurnoEstetica::ETAPAS) - 1) {
            return;
        }
        $t->increment('etapa');

        if ($t->etapa === 2 && $t->mascota->user->phone) {
            $whatsapp->enviar($t->mascota->user->phone, $t->mascota->nombre.' ya está lista para recoger. ¡Lo esperamos!');
        }
    }

    public function with(): array
    {
        $turnos = TurnoEstetica::with('mascota')->whereDate('inicio', today())->orderBy('inicio')->get();

        return [
            'columnas' => collect(TurnoEstetica::ETAPAS)->map(fn ($label, $i) => ['label' => $label, 'items' => $turnos->where('etapa', $i)]),
            'guarderia' => EstanciaGuarderia::with('mascota.user')->whereDate('desde', '<=', today())->whereDate('hasta', '>=', today())->orderBy('desde')->get(),
            'espacios' => config('clinica.guarderia_espacios'),
        ];
    }
};
?>

<div class="flex flex-col gap-[18px]">
    <div class="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] items-start gap-3.5">
        @foreach ($columnas as $i => $col)
            <div class="flex min-h-40 flex-col gap-2.5 rounded-xl bg-sand p-3">
                <span class="flex justify-between px-1 py-0.5 text-[13px] font-semibold">{{ $col['label'] }}<span class="font-mono font-normal text-muted">{{ $col['items']->count() }}</span></span>
                @foreach ($col['items'] as $g)
                    <div class="flex flex-col gap-1.5 rounded-[9px] border border-line bg-white p-3" wire:key="g-{{ $g->id }}">
                        <span class="text-sm font-semibold">{{ $g->mascota->nombre }}</span>
                        <span class="text-[13px] text-muted">{{ $g->servicio }} · {{ $g->inicio->format('H:i') }}</span>
                        @if ($i < 3) <button wire:click="avanzar({{ $g->id }})" class="cursor-pointer self-start text-[13px] font-medium text-brand-500">Avanzar →</button> @endif
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
    <x-ui.card class="gap-3 rounded-xl p-[18px]">
        <div class="flex items-baseline justify-between"><h2 class="text-[15px] font-semibold">Guardería</h2><span class="text-[13px] text-muted">{{ $guarderia->count() }} de {{ $espacios }} espacios ocupados</span></div>
        <div class="overflow-x-auto">
            @forelse ($guarderia as $d)
                <div class="grid min-w-[480px] grid-cols-[minmax(0,1fr)_140px_160px] gap-3 border-b border-line-soft py-2 text-sm" wire:key="d-{{ $d->id }}">
                    <span class="font-medium">{{ $d->mascota->nombre }} <span class="font-normal text-faint">· {{ $d->mascota->user->name }}</span></span>
                    <span class="text-muted">{{ $d->desde->format('d') }} – {{ $d->hasta->translatedFormat('d M') }}</span>
                    <span class="text-[13px]">{{ $d->nota }}</span>
                </div>
            @empty
                <span class="text-sm text-muted">No hay mascotas en guardería hoy.</span>
            @endforelse
        </div>
    </x-ui.card>
</div>
