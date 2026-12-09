<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

new #[Layout('layouts::admin')] #[Title('Auditoría')] class extends Component {
    use WithPagination;

    public const MODULOS = ['Todos', 'Clínica', 'Recetas', 'Inventario', 'Caja', 'Agenda', 'Ventas'];

    #[Url(as: 'modulo')]
    public string $modulo = 'Todos';

    public function filtrar(string $modulo): void
    {
        $this->modulo = in_array($modulo, self::MODULOS, true) ? $modulo : 'Todos';
        $this->resetPage();
    }

    public function with(): array
    {
        return [
            'modulos' => self::MODULOS,
            'registros' => Activity::with('causer')
                ->when($this->modulo !== 'Todos', fn ($q) => $q->where('log_name', $this->modulo))
                ->latest()->latest('id')->paginate(30),
        ];
    }
};
?>

<div class="flex flex-col gap-[18px]">
    <div class="flex flex-wrap gap-2">
        @foreach ($modulos as $f)
            <button wire:click="filtrar('{{ $f }}')" @class(['cursor-pointer rounded-full border px-3 py-1.5 text-[13px]', 'border-ink bg-ink text-white' => $modulo === $f, 'border-line-2 bg-white' => $modulo !== $f])>{{ $f }}</button>
        @endforeach
    </div>
    <div class="overflow-x-auto rounded-xl border border-line bg-white">
        @forelse ($registros as $a)
            <div class="grid min-w-[720px] grid-cols-[110px_150px_120px_minmax(0,1fr)] items-center gap-3 border-b border-line-soft px-[18px] py-3 text-sm" wire:key="a-{{ $a->id }}">
                <span class="font-mono text-xs text-muted">{{ $a->created_at->translatedFormat('d M H:i') }}</span>
                <span class="font-medium">{{ $a->causer?->name ?? 'Sistema' }}</span>
                <span class="justify-self-start rounded-full bg-line-soft px-2 py-0.5 text-xs">{{ $a->log_name }}</span>
                <span class="text-ink-2">{{ $a->description }}</span>
            </div>
        @empty
            <div class="p-[22px] text-center text-sm text-muted">Sin registros.</div>
        @endforelse
    </div>
    {{ $registros->links() }}
</div>
