<?php

use App\Enums\EstadoCita;
use App\Models\Cita;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Agenda')] class extends Component {
    #[Url]
    public ?string $dia = null;

    public function mount(): void { $this->dia ??= today()->toDateString(); }

    public function mover(int $dias): void { $this->dia = Carbon::parse($this->dia)->addDays($dias)->toDateString(); }

    public function avanzar(int $id): void
    {
        $c = Cita::findOrFail($id);
        $c->update(['estado' => $c->estado->siguiente()]);
    }

    public function with(): array
    {
        $citas = Cita::with(['mascota', 'servicio'])->whereDate('inicio', $this->dia)
            ->where('estado', '!=', EstadoCita::Cancelada)->get();

        return [
            'vets' => User::role('Veterinario')->orderBy('name')->get(),
            'porVet' => $citas->groupBy('veterinario_id'),
            'inicioDia' => 9, 'horas' => 10, 'px' => 64,
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-center gap-2">
        <x-ui.button variant="secondary" size="sm" wire:click="mover(-1)">‹</x-ui.button>
        <span class="px-1.5 text-[15px] font-semibold capitalize">{{ \Carbon\Carbon::parse($dia)->locale('es')->isoFormat('dddd D [de] MMMM') }}</span>
        <x-ui.button variant="secondary" size="sm" wire:click="mover(1)">›</x-ui.button>
        <span class="flex-1"></span>
        <span class="text-[13px] text-muted">Clic en una cita para cambiar su estado</span>
    </div>
    <div class="overflow-auto rounded-xl border border-line bg-white">
        <div class="grid min-w-[700px]" style="grid-template-columns: 64px repeat({{ max($vets->count(), 1) }}, minmax(200px, 1fr))">
            <div class="border-b border-line"></div>
            @foreach ($vets as $v)
                <div class="flex flex-col border-b border-l border-line px-3.5 py-3"><span class="text-sm font-semibold">{{ $v->name }}</span><span class="text-xs text-muted">{{ $v->sucursal?->nombre ?? 'Centro' }}</span></div>
            @endforeach
            <div class="relative" style="height: {{ $horas * $px }}px">
                @for ($h = 0; $h < $horas; $h++)
                    <span class="absolute left-2.5 font-mono text-[11px] text-faint" style="top: {{ $h * $px + 6 }}px">{{ str_pad($inicioDia + $h, 2, '0', STR_PAD_LEFT) }}:00</span>
                @endfor
            </div>
            @foreach ($vets as $v)
                <div class="relative border-l border-line bg-[repeating-linear-gradient(#fff_0_63px,#f1eee9_63px_64px)]" style="height: {{ $horas * $px }}px">
                    @foreach ($porVet->get($v->id, collect()) as $c)
                        @php
                            $top = (($c->inicio->hour - $inicioDia) * 60 + $c->inicio->minute) / 60 * $px + 2;
                            $tones = ['warn' => 'bg-warn-50 text-warn-700', 'info' => 'bg-info-50 text-info-700', 'ok' => 'bg-ok-50 text-ok-700', 'mute' => 'bg-line-soft text-ink-3'];
                        @endphp
                        <button wire:click="avanzar({{ $c->id }})" wire:key="a-{{ $c->id }}"
                                class="absolute inset-x-1.5 flex flex-col gap-0.5 overflow-hidden rounded-[7px] px-[9px] py-1.5 text-left {{ $tones[$c->estado->badge()] }}"
                                style="top: {{ $top }}px; height: {{ $c->duracion_min / 60 * $px - 4 }}px">
                            <span class="text-[13px] font-semibold">{{ $c->inicio->format('H:i') }} · {{ $c->mascota->nombre }}</span>
                            <span class="text-xs">{{ $c->servicio->nombre }} — {{ $c->estado->label() }}</span>
                        </button>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
</div>
