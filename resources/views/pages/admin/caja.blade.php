<?php

use App\Enums\MetodoPago;
use App\Models\Caja;
use App\Support\Auditoria;
use App\Support\SucursalActiva;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Caja')] class extends Component {
    #[Validate('required|numeric|min:0|max:100000', as: 'monto de apertura')]
    public string $montoApertura = '300';

    #[Validate('required|string|max:120', as: 'descripción')]
    public string $egresoDescripcion = '';

    #[Validate('required|numeric|min:0.1|max:100000', as: 'monto')]
    public string $egresoMonto = '';

    public function abrir(): void
    {
        $this->validateOnly('montoApertura');
        $sucursal = SucursalActiva::id();

        DB::transaction(function () use ($sucursal) {
            abort_if(Caja::where('sucursal_id', $sucursal)->whereNull('cerrada_at')->lockForUpdate()->exists(), 422, 'La caja ya está abierta.');
            $caja = Caja::create(['sucursal_id' => $sucursal, 'abierta_por' => auth()->id(), 'abierta_at' => now(), 'monto_apertura' => $this->montoApertura]);
            $caja->movimientos()->create(['descripcion' => 'Apertura de caja', 'metodo' => MetodoPago::Efectivo->value, 'monto' => $this->montoApertura, 'user_id' => auth()->id()]);
            Auditoria::registrar('Caja', 'Abrió caja con S/ '.number_format((float) $this->montoApertura, 2), $caja);
        });
    }

    public function cerrar(): void
    {
        DB::transaction(function () {
            $caja = Caja::where('sucursal_id', SucursalActiva::id())->whereNull('cerrada_at')->lockForUpdate()->firstOrFail();
            $caja->update(['cerrada_por' => auth()->id(), 'cerrada_at' => now(), 'monto_cierre' => $caja->saldo()]);
            Auditoria::registrar('Caja', 'Cerró caja · total del día S/ '.number_format($caja->saldo(), 2), $caja);
        });
    }

    public function registrarEgreso(): void
    {
        $this->validateOnly('egresoDescripcion');
        $this->validateOnly('egresoMonto');

        DB::transaction(function () {
            $caja = Caja::where('sucursal_id', SucursalActiva::id())->whereNull('cerrada_at')->lockForUpdate()->firstOrFail();
            $caja->movimientos()->create(['descripcion' => $this->egresoDescripcion, 'metodo' => MetodoPago::Efectivo->value, 'monto' => -abs((float) $this->egresoMonto), 'user_id' => auth()->id()]);
            Auditoria::registrar('Caja', 'Registró egreso de S/ '.number_format((float) $this->egresoMonto, 2).' · '.$this->egresoDescripcion, $caja);
        });

        $this->reset('egresoDescripcion', 'egresoMonto');
    }

    public function with(): array
    {
        $sucursal = SucursalActiva::id();
        $caja = Caja::abierta($sucursal) ?? Caja::where('sucursal_id', $sucursal)->latest('abierta_at')->first();
        $movs = $caja?->movimientos()->oldest()->get() ?? collect();

        return [
            'caja' => $caja?->load('abiertaPor'),
            'abierta' => $caja && ! $caja->cerrada_at,
            'movimientos' => $movs,
            'porMetodo' => collect(MetodoPago::valores())->mapWithKeys(fn ($m) => [$m => (float) $movs->where('metodo', $m)->sum('monto')]),
            'total' => (float) $movs->sum('monto'),
        ];
    }
};
?>

<div class="flex flex-col gap-[18px]">
    <section class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-line bg-white px-5 py-[18px]">
        <div class="flex flex-col gap-1">
            <span class="flex items-center gap-2 text-base font-semibold"><span @class(['size-[9px] rounded-full', 'bg-ok-500' => $abierta, 'bg-faint' => ! $abierta])></span>Caja {{ $abierta ? 'abierta' : 'cerrada' }}</span>
            <span class="text-[13px] text-muted">
                @if ($abierta)
                    Abierta {{ $caja->abierta_at->format('H:i') }} por {{ $caja->abiertaPor->name }} · Saldo esperado @soles($total)
                @elseif ($caja)
                    Cierre registrado · Total del día @soles($caja->monto_cierre)
                @else
                    Aún no se abrió caja en esta sucursal.
                @endif
            </span>
        </div>
        @if ($abierta)
            <x-ui.button variant="secondary" class="border-ink! font-semibold!" wire:click="cerrar" wire:confirm="¿Cerrar la caja? Se registrará el total del día.">Cerrar caja</x-ui.button>
        @else
            <form wire:submit="abrir" class="flex items-end gap-2">
                <x-ui.input label="Monto inicial (S/)" name="montoApertura" wire:model="montoApertura" inputmode="decimal" class="w-28" />
                <x-ui.button type="submit" variant="secondary" class="border-ink! font-semibold!">Abrir caja</x-ui.button>
            </form>
        @endif
    </section>

    <div class="grid grid-cols-[repeat(auto-fit,minmax(150px,1fr))] gap-3.5">
        @foreach ($porMetodo as $metodo => $monto)
            <div class="flex flex-col gap-1 rounded-xl border border-line bg-white px-4 py-3.5"><span class="text-[13px] text-muted">{{ $metodo }}</span><span class="font-mono text-xl font-semibold tracking-tight">@soles($monto)</span></div>
        @endforeach
    </div>

    <div class="overflow-x-auto rounded-xl border border-line bg-white">
        @forelse ($movimientos as $m)
            <div class="grid min-w-[520px] grid-cols-[60px_minmax(0,1fr)_120px_110px] items-center gap-3 border-b border-line-soft px-[18px] py-3 text-sm" wire:key="m-{{ $m->id }}">
                <span class="font-mono text-xs text-muted">{{ $m->created_at->format('H:i') }}</span>
                <span>{{ $m->descripcion }}</span>
                <span class="text-[13px] text-muted">{{ $m->metodo }}</span>
                <span @class(['text-right font-mono text-[13px]', 'text-bad-700' => $m->monto < 0])>{{ $m->monto < 0 ? '− ' : '' }}@soles(abs((float) $m->monto))</span>
            </div>
        @empty
            <div class="p-[22px] text-center text-sm text-muted">Sin movimientos.</div>
        @endforelse
        @if ($abierta)
            <form wire:submit="registrarEgreso" class="flex flex-wrap items-end gap-2 px-[18px] py-3">
                <x-ui.input label="Egreso en efectivo" name="egresoDescripcion" wire:model="egresoDescripcion" placeholder="Compra de bidones de agua" class="min-w-56" />
                <x-ui.input label="Monto (S/)" name="egresoMonto" wire:model="egresoMonto" inputmode="decimal" class="w-28" />
                <x-ui.button type="submit" variant="secondary">Registrar egreso</x-ui.button>
            </form>
        @endif
    </div>
</div>
