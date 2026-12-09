{{-- Sub-layout del área de cliente: <x-layouts::cuenta> --}}
@php
    $tabs = ['cuenta.resumen' => 'Resumen', 'cuenta.mascotas' => 'Mis mascotas', 'cuenta.citas' => 'Mis citas', 'cuenta.pedidos' => 'Pedidos', 'cuenta.perfil' => 'Mi perfil'];
@endphp
<div class="flex flex-wrap items-start gap-6">
    <nav class="sticky top-24 flex max-w-60 flex-[1_1_200px] flex-col gap-0.5">
        <div class="flex flex-col px-3 pb-3.5"><span class="text-base font-semibold">{{ auth()->user()->name }}</span><span class="text-[13px] text-muted">Cliente desde {{ auth()->user()->created_at->year }}</span></div>
        @foreach ($tabs as $r => $label)
            <a href="{{ route($r) }}" wire:navigate @class([
                'rounded-lg px-3 py-[9px] text-sm font-medium no-underline hover:bg-sand hover:no-underline',
                'bg-sand text-ink hover:text-ink' => request()->routeIs($r),
                'text-ink-3 hover:text-ink' => ! request()->routeIs($r),
            ])>{{ $label }}</a>
        @endforeach
    </nav>
    <div class="flex min-w-0 flex-[999_1_520px] flex-col gap-5">{{ $slot }}</div>
</div>
