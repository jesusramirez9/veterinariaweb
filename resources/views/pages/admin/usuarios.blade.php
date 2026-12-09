<?php

use App\Models\User;
use Spatie\Permission\Models\Role;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Usuarios y roles')] class extends Component {
    public function toggle(string $rol, string $modulo): void
    {
        abort_unless(auth()->user()->hasRole('Administrador'), 403);
        if ($rol === 'Administrador') {
            return;
        }
        $role = Role::findByName($rol);
        $perm = 'ver-'.$modulo;
        $role->hasPermissionTo($perm) ? $role->revokePermissionTo($perm) : $role->givePermissionTo($perm);
    }

    /**
     * Vista previa: el administrador navega el panel viendo solo los módulos del rol elegido.
     */
    public function verComo(string $rol): void
    {
        abort_unless(auth()->user()->hasRole('Administrador') && array_key_exists($rol, config('clinica.roles')), 403);
        $rol === 'Administrador' ? session()->forget('panel_como') : session(['panel_como' => $rol]);
        $this->redirectRoute('admin.dashboard', navigate: true);
    }

    public function with(): array
    {
        return [
            'staff' => User::role(array_keys(config('clinica.roles')))->with('roles')->orderBy('name')->get(),
            'roles' => Role::with('permissions')->whereIn('name', array_keys(config('clinica.roles')))->get()->keyBy('name'),
            'modulos' => collect(config('clinica.menu'))->flatten(1),
            'grupos' => config('clinica.menu'),
            'vistaComo' => session('panel_como', 'Administrador'),
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <section class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-white px-[18px] py-4">
        <span class="flex flex-col gap-0.5"><span class="text-[15px] font-semibold">Ver el panel como</span><span class="text-[13px] text-muted">Comprueba qué ve cada rol antes de asignarlo.</span></span>
        <div class="flex flex-wrap gap-1.5">
            @foreach (array_keys(config('clinica.roles')) as $r)
                <button wire:click="verComo('{{ $r }}')" @class(['whitespace-nowrap rounded-full border border-line-2 px-[13px] py-[7px] text-[13px]', 'bg-ink text-white' => $vistaComo === $r, 'bg-white' => $vistaComo !== $r])>{{ $r }}</button>
            @endforeach
        </div>
    </section>

    <div class="overflow-auto rounded-xl border border-line bg-white">
        <div class="grid min-w-[700px] grid-cols-[minmax(180px,1.4fr)_140px_minmax(200px,1.6fr)_120px] border-b border-line px-[18px] py-2.5 text-xs uppercase tracking-[.05em] text-muted"><span>Usuario</span><span>Rol</span><span>Permisos</span><span>Horario</span></div>
        @foreach ($staff as $u)
            @php
                $esAdmin = $u->hasRole('Administrador');
                $perms = $esAdmin ? ['Todo'] : collect($grupos)->filter(fn ($items) => collect($items)->contains(fn ($i) => $u->can('ver-'.$i['id'])))->keys()->all();
            @endphp
            <div class="grid min-w-[700px] grid-cols-[minmax(180px,1.4fr)_140px_minmax(200px,1.6fr)_120px] items-center border-b border-line-soft px-[18px] py-3 text-sm" wire:key="u-{{ $u->id }}">
                <span class="flex flex-col"><span class="font-medium">{{ $u->name }}</span><span class="text-xs text-faint">{{ $u->email }}</span></span>
                <span>{{ $u->cargo ?? $u->roles->pluck('name')->join(' · ') }}</span>
                <span class="flex flex-wrap gap-1">@foreach ($perms as $p)<span class="rounded-full bg-line-soft px-2 py-0.5 text-xs">{{ $p }}</span>@endforeach</span>
                <span class="font-mono text-xs text-muted">{{ $u->horario ?? '—' }}</span>
            </div>
        @endforeach
    </div>

    <x-ui.card :padding="false" class="overflow-auto rounded-xl">
        <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-line px-[18px] py-3.5">
            <span class="flex flex-col gap-0.5"><span class="text-[15px] font-semibold">Permisos por rol</span><span class="text-[13px] text-muted">Permisos de spatie/laravel-permission. El rol Administrador tiene todos.</span></span>
        </div>
        <div class="grid min-w-[680px] grid-cols-[minmax(200px,1.6fr)_repeat(4,minmax(110px,1fr))] border-b border-line px-[18px] py-2.5 text-xs uppercase tracking-[.05em] text-muted">
            <span>Módulo</span>@foreach ($roles->keys() as $r)<span class="text-center">{{ $r }}</span>@endforeach
        </div>
        @foreach ($modulos as $m)
            <div class="grid min-w-[680px] grid-cols-[minmax(200px,1.6fr)_repeat(4,minmax(110px,1fr))] items-center border-b border-line-soft px-[18px] py-2 text-sm" wire:key="perm-{{ $m['id'] }}">
                <span class="flex flex-col"><span>{{ $m['label'] }}</span><span class="font-mono text-[11px] text-faint">ver-{{ $m['id'] }}</span></span>
                @foreach ($roles as $nombre => $rol)
                    @php $on = $nombre === 'Administrador' || $rol->permissions->contains('name', 'ver-'.$m['id']); @endphp
                    <span class="flex justify-center">
                        <button wire:click="toggle('{{ $nombre }}', '{{ $m['id'] }}')" @disabled($nombre === 'Administrador')
                            @class(['grid size-[22px] place-items-center rounded-md border-[1.5px] text-[13px] text-white', 'border-brand-500 bg-brand-500' => $on, 'border-[#cfcac0] bg-white' => ! $on, 'opacity-45' => $nombre === 'Administrador'])>{{ $on ? '✓' : '' }}</button>
                    </span>
                @endforeach
            </div>
        @endforeach
    </x-ui.card>
</div>
