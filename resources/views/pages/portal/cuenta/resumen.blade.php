<?php

use App\Enums\EstadoCita;
use App\Models\Vacuna;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Mi cuenta')] class extends Component {
    public function with(): array
    {
        $u = auth()->user();

        return [
            'proxima' => $u->citas()->with(['servicio', 'sucursal', 'mascota'])
                ->whereIn('estado', [EstadoCita::Pendiente, EstadoCita::Programada])
                ->where('inicio', '>=', now())->orderBy('inicio')->first(),
            'vacunas' => Vacuna::with('mascota')->whereIn('mascota_id', $u->mascotas()->pluck('id'))
                ->where('refuerzo_en', '<=', now()->addDays(30))->orderBy('refuerzo_en')->limit(3)->get(),
            'mascotas' => $u->mascotas,
            'deuda' => $u->facturas()->whereNull('pagada_at')->selectRaw('count(*) as n, coalesce(sum(total), 0) as total')->first(),
        ];
    }
};
?>

<x-layouts::cuenta>
    <h1 class="text-[28px] font-bold tracking-tight">Hola, {{ str(auth()->user()->name)->before(' ') }}</h1>
    @if ($deuda?->n)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-warn-50 px-4 py-3.5 text-sm text-warn-700">
            <span>Tienes {{ $deuda->n }} {{ (int) $deuda->n === 1 ? 'pago pendiente' : 'pagos pendientes' }} por @soles($deuda->total).</span>
            <a href="{{ route('cuenta.pagos') }}" wire:navigate class="whitespace-nowrap rounded-lg bg-ink px-3.5 py-2 text-[13px] font-semibold text-white no-underline hover:text-white hover:no-underline">Pagar ahora</a>
        </div>
    @endif
    <div class="grid gap-4 md:grid-cols-2">
        <section class="flex flex-col gap-2.5 rounded-[14px] bg-night p-5 text-[#f3f1ec]">
            <span class="text-[13px] text-[#b3ada2]">Próxima cita</span>
            @if ($proxima)
                <span class="text-[22px] font-semibold">{{ $proxima->inicio->locale('es')->isoFormat('ddd D MMM · HH:mm') }}</span>
                <span class="text-[15px]">{{ $proxima->servicio->nombre }} para {{ $proxima->mascota->nombre }}</span>
                <span class="text-[13px] text-[#b3ada2]">{{ $proxima->lugar() }}</span>
            @else
                <span class="text-[22px] font-semibold">Sin citas</span>
                <span class="text-[15px]">Reserva la próxima cita de tus mascotas.</span>
            @endif
            <div class="flex gap-2 pt-1.5">
                <a href="{{ route('cuenta.citas') }}" wire:navigate class="whitespace-nowrap rounded-lg border border-ink-3 px-3 py-2 text-[13px] text-[#f3f1ec] no-underline hover:text-white hover:no-underline">Ver detalle</a>
                <a href="{{ route('reservar') }}" wire:navigate class="whitespace-nowrap rounded-lg bg-brand-300 px-3 py-2 text-[13px] font-semibold text-[#10201d] no-underline hover:no-underline">Nueva cita</a>
            </div>
        </section>
        <x-ui.card class="p-5">
            <span class="text-[15px] font-semibold">Recordatorios</span>
            @forelse ($vacunas as $v)
                @php [$estado, $tone] = $v->estado(); @endphp
                <div class="flex items-start gap-2.5 text-sm">
                    <span @class(['mt-1.5 size-2 flex-none rounded-full', 'bg-bad-500' => $tone === 'bad', 'bg-warn-500' => $tone !== 'bad'])></span>
                    <span class="flex flex-col"><span class="font-medium">{{ $v->nombre }} de {{ $v->mascota->nombre }}</span><span class="text-[13px] text-muted">{{ $estado }} · {{ $v->refuerzo_en->locale('es')->isoFormat('D [de] MMMM') }}</span></span>
                </div>
            @empty
                <span class="text-sm text-muted">Todo al día. Te avisaremos cuando se acerque un refuerzo.</span>
            @endforelse
        </x-ui.card>
    </div>
    <section class="flex flex-col gap-3">
        <span class="text-base font-semibold">Mis mascotas</span>
        <div class="grid grid-cols-[repeat(auto-fill,minmax(220px,1fr))] gap-3">
            @foreach ($mascotas as $m)
                <a href="{{ route('cuenta.mascotas', $m) }}" wire:navigate class="flex items-center gap-3 rounded-[14px] border border-line bg-white p-3.5 text-ink no-underline hover:border-brand-300 hover:text-ink hover:no-underline">
                    <x-ui.placeholder class="size-12 flex-none rounded-full" />
                    <span class="flex flex-col"><span class="text-[15px] font-semibold">{{ $m->nombre }}</span><span class="text-[13px] text-muted">{{ $m->especie }} · {{ $m->edad() }}</span></span>
                </a>
            @endforeach
        </div>
    </section>
</x-layouts::cuenta>
