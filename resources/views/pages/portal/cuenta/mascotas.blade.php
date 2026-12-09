<?php

use App\Models\Mascota;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Mis mascotas')] class extends Component {
    public ?int $selId = null;
    public bool $modal = false;
    public ?int $editId = null;
    public array $form = ['nombre' => '', 'especie' => 'Perro', 'raza' => '', 'sexo' => 'Hembra', 'nacimiento' => null, 'peso_kg' => null];

    public function mount(?Mascota $mascota = null): void
    {
        if ($mascota?->exists) {
            abort_unless($mascota->user_id === auth()->id(), 404);
        }
        $this->selId = $mascota?->id ?? auth()->user()->mascotas()->value('id');
    }

    #[Computed]
    public function mascotas() { return auth()->user()->mascotas()->get(); }

    #[Computed]
    public function sel(): ?Mascota
    {
        return auth()->user()->mascotas()->with(['vacunas', 'consultas.veterinario'])->find($this->selId);
    }

    public function crear(): void
    {
        $this->reset('form', 'editId');
        $this->resetValidation();
        $this->modal = true;
    }

    public function editar(): void
    {
        $m = $this->sel;
        $this->editId = $m->id;
        $this->form = ['nombre' => $m->nombre, 'especie' => $m->especie, 'raza' => $m->raza, 'sexo' => $m->sexo, 'nacimiento' => $m->nacimiento?->toDateString(), 'peso_kg' => $m->peso_kg];
        $this->modal = true;
    }

    public function guardar(): void
    {
        $data = $this->validate([
            'form.nombre' => 'required|max:60', 'form.especie' => 'required|in:Perro,Gato,Ave,Conejo,Otro',
            'form.raza' => 'nullable|max:60', 'form.sexo' => 'nullable|in:Hembra,Macho',
            'form.nacimiento' => 'nullable|date|before_or_equal:today', 'form.peso_kg' => 'nullable|numeric|min:0|max:150',
        ], [], ['form.nombre' => 'nombre'])['form'];

        $m = $this->editId
            ? tap(auth()->user()->mascotas()->findOrFail($this->editId))->update($data)
            : auth()->user()->mascotas()->create($data);

        $this->selId = $m->id;
        $this->modal = false;
        unset($this->mascotas, $this->sel);
    }

    public function eliminar(): void
    {
        if ($this->mascotas->count() < 2) {
            $this->addError('form.nombre', 'Debes tener al menos una mascota registrada.');

            return;
        }
        auth()->user()->mascotas()->findOrFail($this->editId)->delete();
        $this->selId = auth()->user()->mascotas()->value('id');
        $this->modal = false;
        unset($this->mascotas, $this->sel);
    }
};
?>

<x-layouts::cuenta>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            @foreach ($this->mascotas as $m)
                <button wire:click="$set('selId', {{ $m->id }})" @class(['whitespace-nowrap rounded-full border border-line-2 px-4 py-2 text-sm font-medium', 'bg-ink text-white' => $selId === $m->id, 'bg-white' => $selId !== $m->id])>{{ $m->nombre }}</button>
            @endforeach
        </div>
        <div class="flex gap-2">
            @if ($this->sel) <x-ui.button variant="secondary" size="sm" wire:click="editar">Editar datos</x-ui.button> @endif
            <button wire:click="crear" class="whitespace-nowrap rounded-lg border border-dashed border-[#b8b2a7] px-3.5 py-2 text-[13px]">+ Agregar mascota</button>
        </div>
    </div>

    @if ($m = $this->sel)
        <x-ui.card class="flex-row flex-wrap items-center gap-5 p-5">
            <x-ui.placeholder label="foto" class="size-[120px] flex-none rounded-[14px] text-[10px]" />
            <div class="flex flex-[1_1_260px] flex-col gap-3">
                <div class="flex flex-col"><span class="text-2xl font-bold">{{ $m->nombre }}</span><span class="text-sm text-muted">{{ $m->especie }} · {{ $m->raza }}</span></div>
                <div class="grid grid-cols-[repeat(auto-fit,minmax(110px,1fr))] gap-2.5 text-sm">
                    <div class="flex flex-col"><span class="text-xs text-faint">Edad</span>{{ $m->edad() }}</div>
                    <div class="flex flex-col"><span class="text-xs text-faint">Peso</span>{{ $m->peso_kg ? $m->peso_kg.' kg' : '—' }}</div>
                    <div class="flex flex-col"><span class="text-xs text-faint">Sexo</span>{{ $m->sexo ?? '—' }}</div>
                    <div class="flex flex-col"><span class="text-xs text-faint">Microchip</span><span class="font-mono text-xs">{{ $m->microchip ?? '—' }}</span></div>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card :padding="false">
            <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-line px-5 py-3.5"><span class="text-[15px] font-semibold">Carnet de vacunas</span><x-ui.button variant="secondary" size="sm">Descargar PDF</x-ui.button></div>
            @forelse ($m->vacunas as $v)
                @php [$estado, $tone] = $v->estado(); @endphp
                <div class="grid grid-cols-[minmax(0,1fr)_120px_auto] items-center gap-3 border-b border-line-soft px-5 py-3 text-sm">
                    <span class="flex flex-col"><span class="font-medium">{{ $v->nombre }}</span><span class="text-xs text-faint">Aplicada {{ $v->aplicada_en->locale('es')->isoFormat('D MMM YYYY') }}</span></span>
                    <span class="text-[13px]">Próx. {{ $v->refuerzo_en?->locale('es')->isoFormat('D MMM YYYY') ?? '—' }}</span>
                    <x-ui.badge :tone="$tone">{{ $estado }}</x-ui.badge>
                </div>
            @empty
                <x-ui.empty title="Aún no hay vacunas registradas" action="Reservar vacunación" :href="route('reservar')">Cuando apliquemos una vacuna en la clínica aparecerá aquí con su fecha de refuerzo.</x-ui.empty>
            @endforelse
        </x-ui.card>

        <x-ui.card :padding="false" class="px-5 pb-2.5 pt-1.5">
            <div class="py-2.5 text-[15px] font-semibold">Historial de visitas</div>
            @forelse ($m->consultas as $c)
                <div class="grid grid-cols-[100px_minmax(0,1fr)] gap-3.5 border-t border-line-soft py-3 text-sm">
                    <span class="font-mono text-xs text-muted">{{ $c->fecha->format('d/m/Y') }}</span>
                    <span class="flex flex-col gap-0.5"><span class="font-medium">{{ $c->motivo }} · {{ $c->veterinario?->name }}</span><span class="leading-normal text-ink-3">{{ $c->tratamiento ?? $c->nota }}</span></span>
                </div>
            @empty
                <x-ui.empty title="Sin visitas todavía">El historial de consultas, diagnósticos y tratamientos se irá completando con cada visita.</x-ui.empty>
            @endforelse
        </x-ui.card>
    @else
        <x-ui.empty title="Aún no registraste mascotas">Agrega a tu mascota para reservar citas y ver su carnet de vacunas.</x-ui.empty>
    @endif

    @if ($modal)
        <div class="fixed inset-0 z-30 grid place-items-center bg-ink/40 p-5" wire:click.self="$set('modal', false)">
            <form wire:submit="guardar" class="flex max-h-[90vh] w-full max-w-[520px] flex-col gap-3.5 overflow-auto rounded-2xl bg-white p-[26px]">
                <div class="flex items-center justify-between gap-2.5"><h2 class="text-xl font-bold">{{ $editId ? 'Editar mascota' : 'Agregar mascota' }}</h2></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.input label="Nombre" name="form.nombre" wire:model="form.nombre" />
                    <x-ui.select label="Especie" name="form.especie" wire:model="form.especie">@foreach (['Perro', 'Gato', 'Ave', 'Conejo', 'Otro'] as $e)<option>{{ $e }}</option>@endforeach</x-ui.select>
                    <x-ui.input label="Raza" name="form.raza" wire:model="form.raza" />
                    <x-ui.select label="Sexo" name="form.sexo" wire:model="form.sexo"><option>Hembra</option><option>Macho</option></x-ui.select>
                    <x-ui.input label="Fecha de nacimiento" name="form.nacimiento" type="date" wire:model="form.nacimiento" />
                    <x-ui.input label="Peso aproximado (kg)" name="form.peso_kg" wire:model="form.peso_kg" inputmode="decimal" />
                </div>
                <div class="flex flex-wrap justify-between gap-2.5 pt-1">
                    @if ($editId) <x-ui.button variant="danger" wire:click="eliminar" wire:confirm="¿Eliminar a esta mascota?">Eliminar</x-ui.button> @endif
                    <span class="flex-1"></span>
                    <x-ui.button variant="secondary" wire:click="$set('modal', false)">Cancelar</x-ui.button>
                    <x-ui.button type="submit">Guardar</x-ui.button>
                </div>
            </form>
        </div>
    @endif
</x-layouts::cuenta>
