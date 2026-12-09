@props(['title' => null])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}Panel · Clínica Huellas</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen" x-data="{ menu: false }">
<div class="grid min-h-screen grid-cols-1 lg:grid-cols-[232px_minmax(0,1fr)]">
    <div x-show="menu" x-cloak x-on:click="menu = false" class="fixed inset-0 z-30 bg-ink/45 lg:hidden"></div>

    <aside :class="menu ? 'left-0' : '-left-[260px]'"
           class="fixed top-0 z-40 flex h-screen w-[248px] flex-col gap-[22px] overflow-auto bg-night px-3.5 py-5 text-[#e9e6df] transition-[left] lg:sticky lg:left-0 lg:w-auto">
        <div class="flex items-center gap-2.5 px-2 py-1">
            <div class="grid size-[30px] place-items-center rounded-lg bg-brand-300 font-bold text-[#10201d]">V</div>
            <div class="flex flex-col"><span class="text-[15px] font-semibold">Clínica Huellas</span><span class="text-xs text-[#9b968c]">Sucursal {{ auth()->user()->sucursal?->nombre ?? 'Centro' }}</span></div>
        </div>
        @php
            // Vista previa «Ver el panel como»: solo para el administrador
            $vistaComo = auth()->user()->hasRole('Administrador') ? session('panel_como') : null;
            $rolVista = $vistaComo ? \Spatie\Permission\Models\Role::findByName($vistaComo) : null;
            $puedeVer = fn (string $id) => $rolVista ? $rolVista->hasPermissionTo('ver-'.$id) : auth()->user()->can('ver-'.$id);
        @endphp
        @foreach (config('clinica.menu') as $grupo => $items)
            @php $visibles = collect($items)->filter(fn ($i) => $puedeVer($i['id'])); @endphp
            @if ($visibles->isNotEmpty())
                <nav class="flex flex-col gap-0.5">
                    <span class="px-2.5 pb-1.5 text-[11px] uppercase tracking-[.08em] text-[#7d786f]">{{ $grupo }}</span>
                    @foreach ($visibles as $item)
                        <a href="{{ route('admin.'.$item['id']) }}" wire:navigate @class([
                            'flex items-center justify-between rounded-[7px] px-2.5 py-2 text-sm no-underline hover:bg-night-2 hover:no-underline',
                            'bg-night-3 text-white hover:text-white' => request()->routeIs('admin.'.$item['id'].'*'),
                            'text-night-text hover:text-white' => ! request()->routeIs('admin.'.$item['id'].'*'),
                        ])>{{ $item['label'] }}</a>
                    @endforeach
                </nav>
            @endif
        @endforeach
        <div class="mt-auto flex items-center gap-2.5 border-t border-[#34312c] p-2.5">
            <div class="grid size-8 place-items-center rounded-full bg-[#3a3732] text-xs font-semibold">{{ auth()->user()->iniciales() }}</div>
            <div class="flex flex-col"><span class="text-[13px] font-medium">{{ auth()->user()->name }}</span><span class="text-xs text-[#9b968c]">{{ $vistaComo ?? auth()->user()->cargo ?? auth()->user()->getRoleNames()->first() }}</span></div>
        </div>
    </aside>

    <main class="flex min-w-0 flex-col">
        <header class="flex flex-wrap items-center justify-between gap-4 border-b border-line bg-paper-2 px-4 py-3 lg:px-8 lg:py-[18px]">
            <div class="flex items-center gap-3">
                <x-ui.button variant="secondary" size="sm" class="lg:hidden" x-on:click="menu = true">Menú</x-ui.button>
                <div class="flex flex-col gap-0.5">
                    <span class="text-xs text-muted">{{ now()->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}</span>
                    <h1 class="text-[22px] font-semibold tracking-tight">{{ $title }}</h1>
                </div>
            </div>
            <div class="flex items-center gap-2.5">
                {{ $actions ?? '' }}
                <livewire:admin.barra />
            </div>
        </header>
        <div class="flex flex-col gap-6 px-4 pb-10 pt-[18px] lg:px-8 lg:pb-12 lg:pt-7">
            @if ($vistaComo)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-[10px] bg-warn-50 px-4 py-3 text-sm text-warn-700">
                    <span>Vista previa del panel con el rol <strong>{{ $vistaComo }}</strong>. Solo se muestran los módulos permitidos.</span>
                    <form method="POST" action="{{ route('admin.vista-previa.salir') }}">@csrf
                        <button type="submit" class="whitespace-nowrap rounded-lg bg-night px-3 py-[7px] text-[13px] font-semibold text-white">Volver a Administrador</button>
                    </form>
                </div>
            @endif
            {{ $slot }}
        </div>
    </main>
</div>
@livewireScripts
<script>if ('serviceWorker' in navigator) { navigator.serviceWorker.register('{{ asset('sw.js') }}'); }</script>
</body>
</html>
