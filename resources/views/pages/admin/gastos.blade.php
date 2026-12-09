<?php

use App\Models\Comprobante;
use App\Models\Gasto;
use App\Support\Auditoria;
use App\Support\PleRegistroCompras;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Layout('layouts::admin')] #[Title('Gastos y contabilidad')] class extends Component {
    public const CATEGORIAS = ['Alquiler', 'Planilla', 'Servicios', 'Proveedores', 'Equipos', 'Marketing', 'Otros'];

    public bool $formulario = false;

    public string $concepto = '';

    public string $proveedor = '';

    public string $categoria = 'Servicios';

    public string $vence_en = '';

    public string $monto = '';

    public string $comprobante_tipo = '01';

    public string $proveedor_ruc = '';

    public string $serie = '';

    public string $numero = '';

    public string $emitido_en = '';

    public function mount(): void
    {
        $this->vence_en = $this->emitido_en = today()->toDateString();
    }

    public function registrar(): void
    {
        $conCpe = $this->comprobante_tipo !== '';
        $datos = $this->validate([
            'concepto' => ['required', 'string', 'max:120'],
            'proveedor' => ['required', 'string', 'max:150'],
            'categoria' => ['required', Rule::in(self::CATEGORIAS)],
            'vence_en' => ['required', 'date'],
            'monto' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'comprobante_tipo' => ['nullable', Rule::in(array_keys(Gasto::COMPROBANTES))],
            'proveedor_ruc' => [Rule::requiredIf($conCpe), 'nullable', 'digits:11'],
            'serie' => [Rule::requiredIf($conCpe), 'nullable', 'alpha_num', 'size:4'],
            'numero' => [Rule::requiredIf($conCpe), 'nullable', 'digits_between:1,20'],
            'emitido_en' => [Rule::requiredIf($conCpe), 'nullable', 'date', 'before_or_equal:today'],
        ], [], ['vence_en' => 'fecha de vencimiento', 'comprobante_tipo' => 'comprobante', 'proveedor_ruc' => 'RUC del proveedor', 'emitido_en' => 'fecha de emisión']);

        $datos = $conCpe
            ? array_merge($datos, ['serie' => strtoupper($this->serie)])
            : array_merge($datos, ['comprobante_tipo' => null, 'proveedor_ruc' => null, 'serie' => null, 'numero' => null, 'emitido_en' => null]);
        $g = Gasto::create($datos);
        Auditoria::registrar('Caja', 'Registró el gasto '.$g->concepto.' · S/ '.number_format((float) $g->monto, 2), $g);

        $this->reset('formulario', 'concepto', 'proveedor', 'monto', 'proveedor_ruc', 'serie', 'numero');
    }

    public function pagar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $g = Gasto::whereNull('pagado_at')->lockForUpdate()->findOrFail($id);
            $g->update(['pagado_at' => now()]);
            Auditoria::registrar('Caja', 'Pagó '.$g->concepto.' · S/ '.number_format((float) $g->monto, 2), $g);
        });
    }

    /**
     * Registro de Compras del mes en formato PLE 8.1 para el contador.
     */
    public function exportar(): StreamedResponse
    {
        $periodo = now()->startOfMonth();
        $gastos = Gasto::whereBetween('emitido_en', [$periodo, $periodo->copy()->endOfMonth()])->get();
        $txt = PleRegistroCompras::generar($gastos, $periodo);
        Auditoria::registrar('Caja', 'Exportó el Registro de Compras '.$periodo->format('m/Y').' (PLE 8.1)');

        return response()->streamDownload(fn () => print ($txt), PleRegistroCompras::nombreArchivo($periodo, $txt !== ''), ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * Detalle legible para el contador (los gastos sin comprobante no entran al PLE).
     */
    public function exportarDetalle(): StreamedResponse
    {
        $gastos = Gasto::whereBetween('vence_en', [now()->startOfMonth(), now()->endOfMonth()])->orderBy('vence_en')->get();

        return response()->streamDownload(function () use ($gastos) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM para Excel
            fputcsv($out, ['Vence', 'Concepto', 'Proveedor', 'RUC', 'Comprobante', 'Serie-Número', 'Emitido', 'Categoría', 'Base', 'IGV', 'Total', 'Pagado el']);
            foreach ($gastos as $g) {
                $cpe = $g->tieneComprobante();
                fputcsv($out, [$g->vence_en->toDateString(), $g->concepto, $g->proveedor, $g->proveedor_ruc, Gasto::COMPROBANTES[(string) $g->comprobante_tipo] ?? 'Sin comprobante', $cpe ? $g->serie.'-'.$g->numero : '', $g->emitido_en?->toDateString(), $g->categoria, $cpe ? $g->base() : '', $cpe ? $g->igv() : '', $g->monto, $g->pagado_at?->toDateString()]);
            }
            fclose($out);
        }, 'gastos-'.now()->format('Y-m').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function with(): array
    {
        $mes = [now()->startOfMonth(), now()->endOfMonth()];
        $gastos = Gasto::whereBetween('vence_en', $mes)->orderBy('vence_en')->get();
        $ingresos = (float) Comprobante::whereBetween('created_at', $mes)->sum('total');
        $total = (float) $gastos->sum('monto');
        $categorias = $gastos->groupBy('categoria')->map(fn ($g) => (float) $g->sum('monto'))->sortDesc();

        return [
            'gastos' => $gastos,
            'kpis' => [
                ['Gastos del mes', $total],
                ['Por pagar', (float) $gastos->whereNull('pagado_at')->sum('monto')],
                ['Ingresos del mes', $ingresos],
                ['Utilidad estimada', $ingresos - $total],
            ],
            'categorias' => $categorias,
            'max' => max($categorias->max() ?? 0, 1),
            'mesNombre' => now()->translatedFormat('F'),
            'categoriasForm' => self::CATEGORIAS,
            'sinComprobante' => $gastos->reject->tieneComprobante()->count(),
        ];
    }
};
?>

<div class="flex flex-col gap-[18px]">
    <div class="flex justify-end"><x-ui.button size="sm" wire:click="$toggle('formulario')">{{ $formulario ? 'Cerrar' : '+ Registrar gasto' }}</x-ui.button></div>
    @if ($formulario)
        <form wire:submit="registrar" class="grid gap-3 rounded-xl border border-line bg-white p-[18px] sm:grid-cols-2 lg:grid-cols-4">
            <x-ui.input label="Concepto" name="concepto" wire:model="concepto" class="lg:col-span-2" />
            <x-ui.input label="Proveedor" name="proveedor" wire:model="proveedor" class="lg:col-span-2" />
            <x-ui.select label="Categoría" name="categoria" wire:model="categoria">@foreach ($categoriasForm as $c) <option>{{ $c }}</option> @endforeach</x-ui.select>
            <x-ui.input label="Vence" name="vence_en" type="date" wire:model="vence_en" />
            <x-ui.input label="Monto (con IGV)" name="monto" type="number" step="0.01" min="0" wire:model="monto" />
            <x-ui.select label="Comprobante" name="comprobante_tipo" wire:model.live="comprobante_tipo">
                @foreach (\App\Models\Gasto::COMPROBANTES as $k => $l) <option value="{{ $k }}">{{ $l }}</option> @endforeach
                <option value="">Sin comprobante (planilla, exterior…)</option>
            </x-ui.select>
            @if ($comprobante_tipo !== '')
                <x-ui.input label="RUC del proveedor" name="proveedor_ruc" wire:model="proveedor_ruc" inputmode="numeric" maxlength="11" />
                <x-ui.input label="Serie" name="serie" wire:model="serie" maxlength="4" placeholder="F001" />
                <x-ui.input label="Número" name="numero" wire:model="numero" inputmode="numeric" />
                <x-ui.input label="Fecha de emisión" name="emitido_en" type="date" wire:model="emitido_en" />
            @endif
            <div class="sm:col-span-2 lg:col-span-4"><x-ui.button type="submit">Registrar gasto</x-ui.button></div>
        </form>
    @endif
    <div class="grid grid-cols-[repeat(auto-fit,minmax(180px,1fr))] gap-3.5">
        @foreach ($kpis as [$l, $v])
            <div class="flex flex-col gap-1 rounded-xl border border-line bg-white px-[18px] py-3.5"><span class="text-[13px] text-muted">{{ $l }}</span><span @class(['font-mono text-[22px] font-semibold tracking-tight', 'text-bad-700' => $v < 0])>@soles($v)</span></div>
        @endforeach
    </div>
    <div class="flex flex-wrap items-start gap-[18px]">
        <div class="min-w-0 flex-[999_1_520px] overflow-x-auto rounded-xl border border-line bg-white">
            <div class="grid min-w-[640px] grid-cols-[minmax(180px,1.4fr)_120px_100px_110px_110px] border-b border-line px-[18px] py-2.5 text-xs uppercase tracking-wider text-muted"><span>Concepto</span><span>Categoría</span><span>Vence</span><span>Monto</span><span>Estado</span></div>
            @foreach ($gastos as $x)
                <div class="grid min-w-[640px] grid-cols-[minmax(180px,1.4fr)_120px_100px_110px_110px] items-center border-b border-line-soft px-[18px] py-3 text-sm" wire:key="g-{{ $x->id }}">
                    <span class="flex flex-col"><span class="font-medium">{{ $x->concepto }}</span><span class="text-xs text-faint">{{ $x->proveedor }}</span></span>
                    <span class="text-[13px] text-muted">{{ $x->categoria }}</span>
                    <span class="text-[13px]">{{ $x->vence_en->translatedFormat('d M') }}</span>
                    <span class="font-mono text-[13px]">@soles($x->monto)</span>
                    <span class="flex">
                        @if ($x->pagado_at)
                            <x-ui.badge tone="ok">Pagado</x-ui.badge>
                        @else
                            <x-ui.button size="sm" class="rounded-[7px] px-2.5 py-[5px] text-xs" wire:click="pagar({{ $x->id }})">Pagar</x-ui.button>
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
        <x-ui.card class="max-w-[380px] flex-[1_1_280px] gap-3.5 rounded-xl p-[18px]">
            <h2 class="text-[15px] font-semibold">Gastos por categoría · {{ $mesNombre }}</h2>
            @foreach ($categorias as $nombre => $monto)
                <div class="flex flex-col gap-1.5 text-sm">
                    <div class="flex justify-between"><span>{{ $nombre }}</span><span class="font-mono text-[13px] text-muted">@soles($monto)</span></div>
                    <div class="h-1.5 overflow-hidden rounded-[3px] bg-line-soft"><div class="h-full bg-brand-300" style="width: {{ round($monto / $max * 100) }}%"></div></div>
                </div>
            @endforeach
            <x-ui.button variant="secondary" wire:click="exportar">Exportar para contador (PLE)</x-ui.button>
            <button type="button" wire:click="exportarDetalle" class="self-center text-[13px] text-brand-600">Descargar detalle en Excel (CSV)</button>
            @if ($sinComprobante) <span class="text-xs text-muted">{{ $sinComprobante }} gasto(s) sin comprobante no entran al Registro de Compras.</span> @endif
        </x-ui.card>
    </div>
</div>
