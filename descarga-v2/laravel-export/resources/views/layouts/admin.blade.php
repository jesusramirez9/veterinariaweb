@props(['title' => null])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}Panel · Clínica Huellas</title>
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
        @foreach (config('clinica.menu') as $grupo => $items)
            @php $visibles = collect($items)->filter(fn ($i) => auth()->user()->can('ver-'.$i['id'])); @endphp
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
            <div class="flex flex-col"><span class="text-[13px] font-medium">{{ auth()->user()->name }}</span><span class="text-xs text-[#9b968c]">{{ auth()->user()->getRoleNames()->first() }}</span></div>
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
            </div>
        </header>
        <div class="flex flex-col gap-6 px-4 pb-10 pt-[18px] lg:px-8 lg:pb-12 lg:pt-7">
            {{ $slot }}
        </div>
    </main>
</div>
@livewireScripts
</body>
</html>
