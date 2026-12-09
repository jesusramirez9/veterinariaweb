<?php

use App\Actions\Ventas\RegistrarCobro;
use App\Enums\MetodoPago;
use App\Models\Factura;
use App\Support\SucursalActiva;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Facturación')] class extends Component {
    #[Url(as: 'f')]
    public ?int $seleccionada = null;

    public string $metodo = 'Efectivo';

    public function abrir(int $id): void
    {
        $this->seleccionada = $id;
        $this->resetErrorBag();
    }

    public function registrarPago(RegistrarCobro $cobrar): void
    {
        $this->validate(['metodo' => ['required', Rule::in(MetodoPago::valores())]], [], ['metodo' => 'método de pago']);

        DB::transaction(function () use ($cobrar) {
            $f = Factura::with(['items', 'user', 'mascota'])->lockForUpdate()->findOrFail($this->seleccionada);
            abort_if($f->pagada_at !== null, 422, 'Esta cuenta ya está pagada.');

            $cobrar(
                metodo: $this->metodo,
                clienteNombre: $f->user->name,
                documento: $f->user->document ?? '00000000',
                concepto: $f->codigo.' · '.$f->user->name,
                items: array_values($f->items->map(fn ($i) => [$i->descripcion, 1, round((float) $i->monto * (1 + config('clinica.igv')), 2)])->all()),
                relaciones: ['user_id' => $f->user_id, 'factura_id' => $f->id],
                sucursalCaja: SucursalActiva::id(),
            );

            $f->update(['pagada_at' => now()]);
        });

        session()->flash('ok', 'Pago registrado y comprobante enviado a SUNAT.');
    }

    public function with(): array
    {
        $facturas = Factura::with('user', 'mascota')->latest('emitida_en')->latest('id')->limit(50)->get();
        $this->seleccionada ??= $facturas->first()?->id;

        return [
            'facturas' => $facturas,
            'f' => $this->seleccionada ? Factura::with(['items', 'user', 'mascota', 'comprobante'])->find($this->seleccionada) : null,
            'metodos' => MetodoPago::valores(),
        ];
    }
};
?>

<div class="grid items-start gap-[18px] lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
    <div class="overflow-x-auto rounded-xl border border-line bg-white">
        <div class="grid min-w-[560px] grid-cols-[100px_minmax(140px,1fr)_100px_110px_100px] border-b border-line px-[18px] py-2.5 text-xs uppercase tracking-wider text-muted"><span>Folio</span><span>Cliente</span><span>Fecha</span><span>Total</span><span>Estado</span></div>
        @foreach ($facturas as $x)
            @php [$estado, $tono] = $x->estado(); @endphp
            <button wire:click="abrir({{ $x->id }})" wire:key="f-{{ $x->id }}" @class(['grid w-full min-w-[560px] cursor-pointer grid-cols-[100px_minmax(140px,1fr)_100px_110px_100px] items-center border-b border-line-soft px-[18px] py-3 text-left text-sm', 'bg-paper-2' => $f?->id === $x->id])>
                <span class="font-mono text-xs">{{ $x->codigo }}</span>
                <span>{{ $x->user->name }}</span>
                <span class="text-[13px] text-muted">{{ $x->emitida_en->translatedFormat('d M') }}</span>
                <span class="font-mono text-[13px]">@soles($x->total)</span>
                <x-ui.badge :tone="$tono" class="justify-self-start">{{ $estado }}</x-ui.badge>
            </button>
        @endforeach
    </div>

    @if ($f)
        <x-ui.card class="gap-3.5 rounded-xl p-5">
            <div class="flex items-baseline justify-between"><span class="text-base font-semibold">{{ $f->codigo }}</span><span class="text-[13px] text-muted">{{ $f->emitida_en->translatedFormat('d M Y') }}</span></div>
            <span class="text-sm">{{ $f->user->name }} · {{ $f->mascota?->nombre }}</span>
            <div class="flex flex-col border-t border-line">
                @foreach ($f->items as $l)
                    <div class="flex justify-between gap-3 border-b border-line-soft py-2.5 text-sm"><span>{{ $l->descripcion }}</span><span class="font-mono text-[13px]">@soles($l->monto)</span></div>
                @endforeach
            </div>
            <div class="flex flex-col gap-1 text-sm">
                <div class="flex justify-between text-muted"><span>Subtotal</span><span class="font-mono">@soles($f->subtotal)</span></div>
                <div class="flex justify-between text-muted"><span>IGV 18%</span><span class="font-mono">@soles($f->igv)</span></div>
                <div class="flex justify-between pt-1.5 text-[17px] font-semibold"><span>Total</span><span class="font-mono">@soles($f->total)</span></div>
            </div>
            @if (session('ok')) <x-ui.alert tone="ok">{{ session('ok') }}</x-ui.alert> @endif
            @error('caja') <x-ui.alert>{{ $message }} <a href="{{ route('admin.caja') }}" wire:navigate>Ir a Caja</a></x-ui.alert> @enderror
            @if ($f->pagada_at)
                <span class="text-[13px] text-muted">Pagada el {{ $f->pagada_at->translatedFormat('d M Y · H:i') }}@if ($f->comprobante) · {{ $f->comprobante->tipoLabel() }} {{ $f->comprobante->folio() }}@endif</span>
                <a href="{{ route('facturas.pdf', $f) }}" class="inline-flex items-center justify-center rounded-[9px] border border-line-2 bg-white px-3.5 py-[11px] text-sm text-ink no-underline hover:bg-paper-2">PDF</a>
            @else
                <x-ui.select label="Método de pago" name="metodo" wire:model="metodo">
                    @foreach ($metodos as $m) <option>{{ $m }}</option> @endforeach
                </x-ui.select>
                <div class="flex gap-2">
                    <x-ui.button class="flex-1" wire:click="registrarPago" wire:loading.attr="disabled">Registrar pago</x-ui.button>
                    <a href="{{ route('facturas.pdf', $f) }}" class="inline-flex items-center rounded-[9px] border border-line-2 bg-white px-3.5 text-sm text-ink no-underline hover:bg-paper-2">PDF</a>
                </div>
            @endif
        </x-ui.card>
    @endif
</div>
