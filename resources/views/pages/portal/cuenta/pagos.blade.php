<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Pagos pendientes')] class extends Component {
    #[Url(as: 'f')]
    public ?int $seleccionada = null;

    public string $metodo = 'Yape';

    public function with(): array
    {
        $deudas = auth()->user()->facturas()->with('items', 'mascota')->whereNull('pagada_at')->orderBy('vence_en')->get();
        if (! $deudas->contains('id', $this->seleccionada)) {
            $this->seleccionada = $deudas->first()?->id;
        }

        return ['deudas' => $deudas, 'sel' => $deudas->firstWhere('id', $this->seleccionada)];
    }
};
?>

<x-layouts::cuenta>
    <h1 class="text-[26px] font-bold tracking-tight">Pagos pendientes</h1>
    @if (session('ok')) <x-ui.alert tone="ok">{{ session('ok') }} <a href="{{ route('cuenta.comprobantes') }}" wire:navigate>Ver comprobantes</a></x-ui.alert> @endif
    <div class="flex flex-wrap items-start gap-[18px]">
        <div class="min-w-0 flex-[999_1_360px] overflow-hidden rounded-[14px] border border-line bg-white">
            @forelse ($deudas as $d)
                @php [$estado, $tono] = $d->estado(); @endphp
                <button wire:click="$set('seleccionada', {{ $d->id }})" wire:key="d-{{ $d->id }}" @class(['grid w-full cursor-pointer grid-cols-[minmax(0,1fr)_auto_auto] items-center gap-3 border-b border-line-soft px-[18px] py-3.5 text-left text-sm', 'bg-paper-2' => $sel?->id === $d->id])>
                    <span class="flex min-w-0 flex-col"><span class="font-medium">{{ $d->items->pluck('descripcion')->implode(', ') }}@if ($d->mascota) · {{ $d->mascota->nombre }}@endif</span><span class="text-[13px] text-muted">{{ $d->codigo }} · vence {{ $d->vence_en->isoFormat('D MMM YYYY') }}</span></span>
                    <span class="font-mono text-sm">@soles($d->total)</span>
                    <x-ui.badge :tone="$tono">{{ $estado }}</x-ui.badge>
                </button>
            @empty
                <x-ui.empty title="Estás al día">No tienes pagos pendientes con la clínica.</x-ui.empty>
            @endforelse
        </div>
        @if ($sel)
            <form method="POST" action="{{ route('pagos.pagar', $sel) }}" class="flex max-w-[400px] flex-[1_1_300px] flex-col gap-3.5 rounded-[14px] border border-line bg-white p-5">
                @csrf
                <input type="hidden" name="metodo" value="{{ $metodo }}">
                <input type="hidden" name="token" value="">
                <span class="text-base font-semibold">Pagar @soles($sel->total)</span>
                <span class="text-sm text-ink-3">{{ $sel->items->pluck('descripcion')->implode(', ') }}@if ($sel->mascota) · {{ $sel->mascota->nombre }}@endif</span>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['Yape', 'Plin', 'Tarjeta'] as $m)
                        <button type="button" wire:click="$set('metodo', '{{ $m }}')" @class(['cursor-pointer rounded-[9px] border-[1.5px] bg-white px-1.5 py-3 text-sm font-semibold', 'border-brand-500' => $metodo === $m, 'border-line-2' => $metodo !== $m])>{{ $m }}</button>
                    @endforeach
                </div>
                @if ($metodo === 'Tarjeta')
                    {{-- Sin name: la tarjeta no llega al servidor. TODO: tokenizar con el SDK de la pasarela. --}}
                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="col-span-2"><x-ui.input label="Número de tarjeta" placeholder="4111 1111 1111 1111" inputmode="numeric" autocomplete="cc-number" class="font-mono" /></div>
                        <x-ui.input label="Vencimiento" placeholder="MM/AA" autocomplete="cc-exp" />
                        <x-ui.input label="CVV" placeholder="123" inputmode="numeric" autocomplete="cc-csc" />
                    </div>
                @else
                    <div class="flex items-center gap-3.5">
                        <x-ui.placeholder label="QR" class="size-[110px] flex-none rounded-[10px]" />
                        <span class="text-[13px] leading-normal text-ink-3">Escanea el QR con tu app o yapea al {{ config('clinica.empresa.whatsapp') }}. El pago se confirma automáticamente.</span>
                    </div>
                @endif
                @error('pago') <x-ui.alert>{{ $message }}</x-ui.alert> @enderror
                @error('metodo') <x-ui.alert>{{ $message }}</x-ui.alert> @enderror
                <x-ui.button type="submit">Confirmar pago</x-ui.button>
            </form>
        @endif
    </div>
</x-layouts::cuenta>
