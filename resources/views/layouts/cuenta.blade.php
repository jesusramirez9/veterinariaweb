{{-- Sub-layout del área de cliente: <x-layouts::cuenta> --}}
@php
    $u = auth()->user();
    $tabs = [
        'cuenta.resumen' => ['Resumen', 0],
        'cuenta.mascotas' => ['Mis mascotas', 0],
        'cuenta.citas' => ['Mis citas', 0],
        'cuenta.plan' => ['Mi plan', 0],
        'cuenta.pagos' => ['Pagos', $u->facturas()->whereNull('pagada_at')->count()],
        'cuenta.pedidos' => ['Pedidos', $u->pedidos()->where('estado', '!=', \App\Enums\EstadoPedido::Entregado)->count()],
        'cuenta.comprobantes' => ['Comprobantes', 0],
        'cuenta.mensajes' => ['Mensajes', (int) $u->conversacion?->no_leidos_cliente],
        'cuenta.perfil' => ['Mi perfil', 0],
    ];
@endphp
<div class="flex flex-wrap items-start gap-6">
    <nav class="flex w-full flex-row gap-0.5 overflow-x-auto md:sticky md:top-24 md:w-auto md:max-w-60 md:flex-[1_1_200px] md:flex-col" aria-label="Mi cuenta">
        <div class="hidden flex-col px-3 pb-3.5 md:flex"><span class="text-base font-semibold">{{ $u->name }}</span><span class="text-[13px] text-muted">Cliente desde {{ $u->created_at->year }}</span></div>
        @foreach ($tabs as $r => [$label, $badge])
            <a href="{{ route($r) }}" wire:navigate @class([
                'flex items-center justify-between gap-2 whitespace-nowrap rounded-lg px-3 py-[9px] text-sm font-medium no-underline hover:bg-sand hover:no-underline',
                'bg-sand text-ink hover:text-ink' => request()->routeIs($r),
                'text-ink-3 hover:text-ink' => ! request()->routeIs($r),
            ])>{{ $label }}@if ($badge)<span class="grid h-[18px] min-w-[18px] place-items-center rounded-full bg-brand-500 px-1 text-[11px] text-white">{{ $badge }}</span>@endif</a>
        @endforeach
    </nav>
    <div class="flex min-w-0 flex-[999_1_520px] flex-col gap-5">{{ $slot }}</div>
</div>
