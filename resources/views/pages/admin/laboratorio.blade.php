<?php

use App\Models\Consulta;
use App\Models\OrdenLaboratorio;
use App\Support\Auditoria;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Laboratorio y diagnóstico')] class extends Component {
    #[Url(as: 'orden')]
    public ?int $seleccionada = null;

    public function abrir(int $id): void
    {
        $this->seleccionada = $id;
    }

    public function adjuntar(): void
    {
        DB::transaction(function () {
            $o = OrdenLaboratorio::with('mascota')->lockForUpdate()->findOrFail($this->seleccionada);
            abort_unless($o->listo(), 422, 'La orden aún no tiene resultados.');
            abort_if($o->adjuntado_at !== null, 422, 'Ya está en la historia clínica.');

            Consulta::create([
                'mascota_id' => $o->mascota_id,
                'veterinario_id' => auth()->id(),
                'fecha' => today(),
                'motivo' => 'Resultado de laboratorio · '.$o->examen,
                'nota' => collect($o->resultados)->map(fn ($r) => $r[0].': '.$r[1].' (ref. '.$r[2].')')->implode("\n"),
            ]);
            $o->update(['adjuntado_at' => now()]);
            Auditoria::registrar('Clínica', 'Adjuntó '.$o->codigo.' ('.$o->examen.') a la historia clínica de '.$o->mascota->nombre, $o);
        });
    }

    public function with(): array
    {
        $ordenes = OrdenLaboratorio::with('mascota', 'solicitante')->latest()->limit(40)->get();
        $this->seleccionada ??= $ordenes->first()?->id;

        return ['ordenes' => $ordenes, 'o' => $ordenes->firstWhere('id', $this->seleccionada) ?? ($this->seleccionada ? OrdenLaboratorio::with('mascota', 'solicitante')->find($this->seleccionada) : null)];
    }
};
?>

<div class="grid items-start gap-[18px] lg:grid-cols-2">
    @php $colores = ['#1f1d1a', 'oklch(0.5 0.11 70)', 'oklch(0.5 0.14 25)']; @endphp
    <div class="overflow-hidden rounded-xl border border-line bg-white">
        @foreach ($ordenes as $l)
            <button wire:click="abrir({{ $l->id }})" wire:key="l-{{ $l->id }}" @class(['grid w-full cursor-pointer grid-cols-[72px_minmax(0,1fr)_auto] items-center gap-3 border-b border-line-soft px-[18px] py-[13px] text-left text-sm', 'bg-paper-2' => $o?->id === $l->id])>
                <span class="font-mono text-xs text-muted">{{ $l->codigo }}</span>
                <span class="flex min-w-0 flex-col"><span class="font-medium">{{ $l->examen }}</span><span class="text-[13px] text-muted">{{ $l->mascota->nombre }} · {{ $l->created_at->translatedFormat('d M') }}</span></span>
                <x-ui.badge :tone="$l->listo() ? 'ok' : 'info'">{{ $l->listo() ? 'Listo' : 'En proceso' }}</x-ui.badge>
            </button>
        @endforeach
    </div>
    @if ($o)
        <x-ui.card class="gap-3.5 rounded-xl p-5">
            <div class="flex flex-col gap-0.5"><span class="text-base font-semibold">{{ $o->examen }}</span><span class="text-[13px] text-muted">{{ $o->mascota->nombre }} · {{ $o->codigo }} · {{ $o->solicitante?->name }}</span></div>
            @if ($o->listo())
                <div class="flex flex-col border-t border-line">
                    @foreach ($o->resultados as [$p, $v, $ref, $alerta])
                        <div class="grid grid-cols-[minmax(0,1fr)_90px_110px] items-center gap-2.5 border-b border-line-soft py-[9px] text-sm">
                            <span>{{ $p }}</span><span class="font-mono text-[13px] font-medium" style="color: {{ $colores[$alerta] ?? $colores[0] }}">{{ $v }}</span><span class="text-xs text-faint">{{ $ref }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                @php $eta = $o->resultado_estimado_at; @endphp
                <div class="rounded-lg bg-[#f7f5f1] p-5 text-center text-sm text-muted">Muestra en proceso. Resultados estimados: {{ $eta ? ($eta->isToday() ? 'Hoy' : ($eta->isTomorrow() ? 'Mañana' : $eta->translatedFormat('d M'))).' '.$eta->format('H:i') : 'por confirmar' }}</div>
            @endif
            <div class="grid grid-cols-2 gap-2.5">
                <x-ui.placeholder label="radiografía" class="aspect-[4/3] rounded-lg" />
                <x-ui.placeholder label="ecografía / PDF" class="aspect-[4/3] rounded-lg" />
            </div>
            @if ($o->adjuntado_at)
                <x-ui.alert tone="ok">Adjuntado a la historia clínica el {{ $o->adjuntado_at->translatedFormat('d M · H:i') }}.</x-ui.alert>
            @else
                <x-ui.button variant="secondary" wire:click="adjuntar" :disabled="! $o->listo()">Adjuntar a historia clínica</x-ui.button>
            @endif
        </x-ui.card>
    @endif
</div>
