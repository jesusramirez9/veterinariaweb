<?php

use App\Models\Mascota;
use App\Support\Auditoria;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Ficha del paciente')] class extends Component {
    public Mascota $mascota;
    public string $tab = 'historia';

    public bool $nuevaReceta = false;

    public string $medicamento = '';

    public string $indicaciones = '';

    public function emitirReceta(): void
    {
        abort_unless(auth()->user()->can('ver-pacientes'), 403);
        $this->validate([
            'medicamento' => ['required', 'string', 'max:150'],
            'indicaciones' => ['required', 'string', 'max:500'],
        ], [], ['indicaciones' => 'dosis e indicaciones']);

        $r = $this->mascota->recetas()->create([
            'veterinario_id' => auth()->id(), 'medicamento' => $this->medicamento,
            'indicaciones' => $this->indicaciones, 'emitida_en' => today(),
        ]);
        Auditoria::registrar('Clínica', 'Emitió receta de '.$r->medicamento.' para '.$this->mascota->nombre, $r);
        $this->reset('nuevaReceta', 'medicamento', 'indicaciones');
    }

    public function anularReceta(int $id): void
    {
        $r = $this->mascota->recetas()->whereNull('anulada_at')->findOrFail($id);
        $r->update(['anulada_at' => now()]);
        Auditoria::registrar('Clínica', 'Anuló la receta de '.$r->medicamento.' de '.$this->mascota->nombre, $r);
    }

    public function with(): array
    {
        $this->mascota->load(['user', 'vacunas', 'consultas.veterinario', 'adjuntos' => fn ($q) => $q->latest(), 'recetas' => fn ($q) => $q->with('veterinario')->latest('emitida_en')->latest('id')]);

        return [];
    }
};
?>

<div class="flex flex-col gap-6">
    <a href="{{ route('admin.pacientes') }}" wire:navigate class="text-[13px]">‹ Volver a pacientes</a>
    <div class="flex flex-wrap items-start gap-[18px]">
        <x-ui.card class="max-w-[360px] flex-[1_1_280px] rounded-xl p-5">
            <x-ui.placeholder label="foto de la mascota" class="aspect-[4/3] rounded-[10px] text-xs" />
            <div class="flex flex-col gap-0.5"><span class="text-[22px] font-semibold">{{ $mascota->nombre }}</span><span class="text-sm text-muted">{{ $mascota->especie }} · {{ $mascota->raza }} · {{ $mascota->codigo }}</span></div>
            <div class="grid grid-cols-2 gap-3 text-sm">
                <div class="flex flex-col"><span class="text-xs text-muted">Edad</span>{{ $mascota->edad() }}</div>
                <div class="flex flex-col"><span class="text-xs text-muted">Peso</span>{{ $mascota->peso_kg ? $mascota->peso_kg.' kg' : '—' }}</div>
                <div class="flex flex-col"><span class="text-xs text-muted">Sexo</span>{{ $mascota->sexo ?? '—' }}</div>
                <div class="flex flex-col"><span class="text-xs text-muted">Microchip</span><span class="font-mono text-xs">{{ $mascota->microchip ?? '—' }}</span></div>
            </div>
            <x-ui.alert><strong>Alergias:</strong> {{ $mascota->alergias ?? 'Ninguna conocida' }}</x-ui.alert>
            <div class="flex flex-col gap-0.5 border-t border-line pt-3.5 text-sm"><span class="text-xs text-muted">Propietario</span><span class="font-medium">{{ $mascota->user->name }}</span><span class="text-muted">{{ $mascota->user->phone }}</span></div>
        </x-ui.card>
        <x-ui.card :padding="false" class="min-w-0 flex-[999_1_420px] rounded-xl">
            <div class="flex gap-1 border-b border-line px-2.5 py-2">
                @foreach (['historia' => 'Historia clínica', 'vacunas' => 'Vacunas', 'recetas' => 'Recetas'] as $id => $l)
                    <button wire:click="$set('tab', '{{ $id }}')" @class(['rounded-[7px] px-3.5 py-2 text-sm font-medium', 'bg-line-soft text-ink' => $tab === $id, 'text-muted' => $tab !== $id])>{{ $l }}</button>
                @endforeach
            </div>
            <div class="px-5 pb-5 pt-2">
                @if ($tab === 'historia')
                    @if ($mascota->adjuntos->isNotEmpty())
                        <div class="flex flex-col gap-2 border-b border-line-soft py-4">
                            <span class="text-[13px] font-medium text-muted">Fotos y videos compartidos por el cliente</span>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($mascota->adjuntos as $a)
                                    <a href="{{ route('adjuntos.show', $a) }}" target="_blank" class="grid size-20 place-items-center overflow-hidden rounded-lg border border-line bg-line-soft text-[11px] text-muted" title="{{ $a->nombre }} · {{ $a->created_at->format('d/m/Y H:i') }}">
                                        @if ($a->esImagen()) <img src="{{ route('adjuntos.show', $a) }}" alt="{{ $a->nombre }}" class="size-full object-cover"> @else Video @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @forelse ($mascota->consultas as $c)
                        <div class="grid grid-cols-[96px_minmax(0,1fr)] gap-4 border-b border-line-soft py-4">
                            <span class="font-mono text-xs text-muted">{{ $c->fecha->format('d/m/Y') }}</span>
                            <div class="flex flex-col gap-1.5">
                                <span class="text-[15px] font-semibold">{{ $c->motivo }} <span class="text-[13px] font-normal text-faint">· {{ $c->veterinario?->name }}</span></span>
                                <span class="text-pretty text-sm leading-normal text-ink-2">{{ $c->nota }}</span>
                                @if ($c->tratamiento) <span class="text-[13px] text-brand-600">Tratamiento: {{ $c->tratamiento }}</span> @endif
                            </div>
                        </div>
                    @empty
                        <x-ui.empty title="Sin consultas registradas">Las consultas de este paciente aparecerán aquí.</x-ui.empty>
                    @endforelse
                @elseif ($tab === 'recetas')
                    <div class="flex flex-col gap-3 pt-3">
                        @if ($nuevaReceta)
                            <form wire:submit="emitirReceta" class="flex flex-col gap-3 rounded-[10px] border border-line-soft p-4">
                                <x-ui.input label="Medicamento" name="medicamento" wire:model="medicamento" placeholder="Ej. Amoxicilina 250 mg" />
                                <x-ui.input label="Dosis e indicaciones" name="indicaciones" wire:model="indicaciones" placeholder="Ej. 1 tableta cada 12 h durante 7 días" />
                                <div class="flex gap-2"><x-ui.button type="submit" size="sm">Emitir receta</x-ui.button><x-ui.button type="button" variant="secondary" size="sm" wire:click="$set('nuevaReceta', false)">Cancelar</x-ui.button></div>
                            </form>
                        @else
                            <x-ui.button variant="secondary" size="sm" class="self-start" wire:click="$set('nuevaReceta', true)">+ Nueva receta</x-ui.button>
                        @endif
                        @forelse ($mascota->recetas as $r)
                            <div @class(['flex flex-wrap justify-between gap-3 rounded-[10px] border border-line-soft px-4 py-3.5', 'opacity-60' => $r->anulada_at]) wire:key="r-{{ $r->id }}">
                                <div class="flex flex-col gap-[3px]">
                                    <span @class(['font-semibold', 'line-through' => $r->anulada_at])>{{ $r->medicamento }}</span>
                                    <span class="text-[13px] text-muted">{{ $r->indicaciones }}</span>
                                    @if ($r->veterinario) <span class="text-xs text-faint">{{ $r->veterinario->name }}</span> @endif
                                </div>
                                <div class="flex flex-col items-end gap-1.5">
                                    <span class="font-mono text-xs text-muted">{{ $r->emitida_en->format('d/m/Y') }}</span>
                                    @if ($r->anulada_at)
                                        <x-ui.badge tone="bad">Anulada</x-ui.badge>
                                    @else
                                        <button wire:click="anularReceta({{ $r->id }})" wire:confirm="¿Anular esta receta?" class="text-xs text-bad-700">Anular</button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <x-ui.empty title="Sin recetas">Las recetas emitidas para este paciente aparecerán aquí.</x-ui.empty>
                        @endforelse
                    </div>
                @else
                    @foreach ($mascota->vacunas as $v)
                        @php [$estado, $tone] = $v->estado(); @endphp
                        <div class="grid grid-cols-[minmax(0,1fr)_110px_110px_110px] items-center gap-3 border-b border-line-soft py-3 text-sm">
                            <span class="font-medium">{{ $v->nombre }}</span>
                            <span class="text-[13px] text-muted">{{ $v->aplicada_en->format('d/m/Y') }}</span>
                            <span class="text-[13px]">{{ $v->refuerzo_en?->format('d/m/Y') ?? '—' }}</span>
                            <x-ui.badge :tone="$tone" class="justify-self-start">{{ $estado }}</x-ui.badge>
                        </div>
                    @endforeach
                @endif
            </div>
        </x-ui.card>
    </div>
</div>
