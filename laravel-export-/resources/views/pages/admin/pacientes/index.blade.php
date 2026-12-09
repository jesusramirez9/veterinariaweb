<?php

use App\Models\Mascota;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Pacientes')] class extends Component {
    use WithPagination;

    #[Url] public string $q = '';
    #[Url] public string $especie = 'Todos';

    public function updated(): void { $this->resetPage(); }

    public function with(): array
    {
        return ['mascotas' => Mascota::with(['user', 'consultas' => fn ($q) => $q->latest('fecha')->limit(1)])
            ->when($this->especie !== 'Todos', fn ($q) => $q->where('especie', $this->especie))
            ->when(trim($this->q), fn ($q, $t) => $q->where(fn ($w) => $w->where('nombre', 'like', "%$t%")->orWhere('codigo', 'like', "%$t%")
                ->orWhere('raza', 'like', "%$t%")->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$t%"))))
            ->orderBy('nombre')->paginate(20)];
    }
};
?>

<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-center gap-2">
        <input wire:model.live.debounce.300ms="q" placeholder="Buscar mascota, propietario o código…" class="w-[280px] max-w-full rounded-lg border border-line-2 bg-white px-3 py-[9px] text-sm outline-none">
        @foreach (['Todos', 'Perro', 'Gato', 'Ave', 'Conejo'] as $e)
            <button wire:click="$set('especie', '{{ $e }}')" @class(['rounded-full border border-line-2 px-3 py-1.5 text-[13px]', 'bg-ink text-white' => $especie === $e, 'bg-white' => $especie !== $e])>{{ $e }}</button>
        @endforeach
    </div>
    <div class="overflow-auto rounded-xl border border-line bg-white">
        <div class="grid min-w-[760px] grid-cols-[minmax(160px,1.4fr)_minmax(120px,1fr)_80px_80px_minmax(140px,1fr)_110px] border-b border-line px-[18px] py-2.5 text-xs uppercase tracking-[.05em] text-muted">
            <span>Mascota</span><span>Raza</span><span>Edad</span><span>Peso</span><span>Propietario</span><span>Última visita</span>
        </div>
        @forelse ($mascotas as $m)
            <a href="{{ route('admin.pacientes.show', $m) }}" wire:navigate wire:key="m-{{ $m->id }}" class="grid min-w-[760px] grid-cols-[minmax(160px,1.4fr)_minmax(120px,1fr)_80px_80px_minmax(140px,1fr)_110px] items-center border-b border-line-soft px-[18px] py-3 text-sm text-ink no-underline hover:bg-[#faf9f6] hover:text-ink hover:no-underline">
                <span class="flex items-center gap-2.5">
                    <span class="grid size-[30px] place-items-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700">{{ mb_substr($m->nombre, 0, 1) }}</span>
                    <span class="flex flex-col"><span class="font-medium">{{ $m->nombre }}</span><span class="text-xs text-faint">{{ $m->especie }} · {{ $m->codigo }}</span></span>
                </span>
                <span>{{ $m->raza }}</span><span>{{ $m->edad() }}</span><span class="font-mono text-[13px]">{{ $m->peso_kg ? $m->peso_kg.' kg' : '—' }}</span>
                <span>{{ $m->user->name }}</span><span class="text-muted">{{ $m->consultas->first()?->fecha->format('d/m/Y') ?? '—' }}</span>
            </a>
        @empty
            <div class="p-7 text-center text-sm text-muted">Sin resultados para la búsqueda.</div>
        @endforelse
    </div>
    {{ $mascotas->links() }}
</div>
