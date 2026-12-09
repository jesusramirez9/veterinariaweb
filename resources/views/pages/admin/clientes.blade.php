<?php

use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Clientes')] class extends Component {
    #[Url(as: 'q')]
    public string $buscar = '';

    public function with(): array
    {
        return [
            'clientes' => User::query()
                ->whereDoesntHave('roles')
                ->when($this->buscar, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$this->buscar}%")->orWhere('email', 'like', "%{$this->buscar}%")->orWhere('document', 'like', "%{$this->buscar}%")->orWhereHas('mascotas', fn ($m) => $m->where('nombre', 'like', "%{$this->buscar}%"))))
                ->with('mascotas:id,user_id,nombre')
                ->withSum(['facturas as saldo' => fn ($q) => $q->whereNull('pagada_at')], 'total')
                ->orderBy('name')->paginate(24),
        ];
    }
};
?>

<div class="flex flex-col gap-[18px]">
    <x-ui.input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar por nombre, DNI, correo o mascota…" class="max-w-md" aria-label="Buscar cliente" />
    <div class="grid grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-3.5">
        @forelse ($clientes as $c)
            <div class="flex flex-col gap-2.5 rounded-xl border border-line bg-white px-[18px] py-4" wire:key="c-{{ $c->id }}">
                <div class="flex items-baseline justify-between gap-2"><span class="text-[15px] font-semibold">{{ $c->name }}</span><span class="font-mono text-xs text-faint">{{ $c->codigoCliente() }}</span></div>
                <div class="flex flex-col gap-0.5 text-[13px] text-muted"><span>{{ $c->phone ?? '—' }}</span><span>{{ $c->email }}</span></div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($c->mascotas as $m)
                        <a href="{{ route('admin.pacientes.show', $m) }}" wire:navigate class="whitespace-nowrap rounded-full bg-line-soft px-[9px] py-[3px] text-xs text-ink no-underline">{{ $m->nombre }}</a>
                    @endforeach
                </div>
                <div class="flex justify-between border-t border-line-soft pt-2.5 text-[13px]"><span class="text-muted">Saldo</span><span @class(['font-mono', 'text-bad-700' => $c->saldo > 0])>@soles($c->saldo ?? 0)</span></div>
            </div>
        @empty
            <x-ui.card class="col-span-full"><x-ui.empty title="Sin resultados">No encontramos clientes con «{{ $buscar }}».</x-ui.empty></x-ui.card>
        @endforelse
    </div>
    {{ $clientes->links() }}
</div>
