@props(['title' => null])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}Clínica Huellas</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen">
<div class="flex min-h-screen flex-col">
    <header class="sticky top-0 z-20 border-b border-line bg-paper-2">
        <div class="mx-auto flex max-w-[1180px] flex-wrap items-center gap-5 px-6 py-3.5">
            <a href="{{ route('inicio') }}" wire:navigate class="flex items-center gap-2.5 text-ink no-underline hover:text-ink hover:no-underline">
                <span class="grid size-8 place-items-center rounded-[9px] bg-brand-300 font-bold text-[#10201d]">V</span>
                <span class="text-base font-semibold">Clínica Huellas</span>
            </a>
            <nav class="flex flex-wrap gap-1">
                @foreach (['inicio' => 'Inicio', 'tienda' => 'Tienda', 'planes' => 'Planes de salud', 'reservar' => 'Reservar cita'] as $r => $label)
                    <a href="{{ route($r) }}" wire:navigate @class([
                        'whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium no-underline hover:bg-sand hover:no-underline',
                        'bg-sand text-ink hover:text-ink' => request()->routeIs($r.'*'),
                        'text-ink-3 hover:text-ink' => ! request()->routeIs($r.'*'),
                    ])>{{ $label }}</a>
                @endforeach
            </nav>
            <span class="flex-1"></span>
            <div class="flex flex-wrap items-center gap-2">
                <livewire:portal.cart-button />
                @guest
                    <x-ui.button variant="ghost" :href="route('login')">Ingresar</x-ui.button>
                    <x-ui.button variant="dark" :href="route('register')">Crear cuenta</x-ui.button>
                @else
                    <a href="{{ route('cuenta.resumen') }}" wire:navigate class="flex items-center gap-2 whitespace-nowrap rounded-full border border-line-2 bg-white py-[5px] pl-[5px] pr-3 text-sm text-ink no-underline hover:text-ink hover:no-underline">
                        <span class="grid size-7 place-items-center rounded-full bg-brand-50 text-xs font-semibold text-brand-700">{{ auth()->user()->iniciales() }}</span>Mi cuenta
                    </a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="px-2.5 py-2 text-[13px] text-muted">Salir</button></form>
                @endguest
            </div>
        </div>
        @guest
            <div class="bg-sand text-[13px] text-ink-3">
                <div class="mx-auto max-w-[1180px] px-6 py-[7px] leading-normal">
                    Estás navegando como visitante. Puedes comprar sin cuenta; para reservar citas y ver el historial de tus mascotas,
                    <a href="{{ route('login') }}" class="font-semibold">ingresa</a> o <a href="{{ route('register') }}" class="font-semibold">crea tu cuenta</a>.
                </div>
            </div>
        @endguest
    </header>

    <main class="mx-auto flex w-full max-w-[1180px] flex-1 flex-col gap-7 px-6 pb-16 pt-8">
        {{ $slot }}
    </main>

    <footer class="border-t border-line bg-sand">
        <div class="mx-auto flex max-w-[1180px] flex-wrap justify-between gap-8 px-6 py-7 text-sm text-ink-3">
            <div class="flex flex-col gap-1"><span class="font-semibold text-ink">Clínica Veterinaria Huellas</span><span>RUC 20612345678</span><span>Lun–Sáb 8:00–20:00 · Dom 9:00–14:00</span></div>
            <div class="flex flex-col gap-1"><span class="font-semibold text-ink">Contacto</span><span>Emergencias 24 h · 01 445 2020</span><span>WhatsApp · 987 654 321</span></div>
            <div class="flex flex-col gap-1"><span class="font-semibold text-ink">Legal</span><a href="#">Términos y condiciones</a><a href="#">Política de privacidad</a><a href="{{ route('reclamaciones') }}" wire:navigate>Libro de reclamaciones</a></div>
        </div>
    </footer>
</div>
<livewire:portal.cart-drawer />
@livewireScripts
<script>if ('serviceWorker' in navigator) { navigator.serviceWorker.register('{{ asset('sw.js') }}'); }</script>
</body>
</html>
