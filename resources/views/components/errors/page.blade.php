@props(['code', 'title', 'action', 'href'])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Clínica Huellas</title>
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center px-6">
    <section class="flex max-w-[520px] flex-col items-center gap-3.5 text-center">
        <span class="font-mono text-6xl font-medium tracking-tighter text-[#cfcac0]">{{ $code }}</span>
        <h1 class="text-[26px] font-bold tracking-tight">{{ $title }}</h1>
        <p class="text-[15px] leading-relaxed text-ink-3">{{ $slot }}</p>
        <div class="flex flex-wrap justify-center gap-2.5 pt-1.5">
            <x-ui.button :href="$href">{{ $action }}</x-ui.button>
            <x-ui.button variant="secondary" :href="url('/')">Ir al inicio</x-ui.button>
        </div>
        <span class="text-[13px] text-faint">¿Una emergencia? Llama al 01 445 2020.</span>
    </section>
</body>
</html>
