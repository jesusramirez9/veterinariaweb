<?php

use App\Enums\EstadoCita;
use App\Models\Cita;
use App\Models\Comprobante;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Reportes')] class extends Component {
    public function with(): array
    {
        $anio = now()->year;
        $porMes = Comprobante::whereYear('created_at', $anio)->get(['created_at', 'total'])
            ->groupBy(fn ($c) => (int) $c->created_at->format('n'))->map(fn ($g) => (float) $g->sum('total'));
        $max = max($porMes->max() ?? 0, 1);

        $anterior = now()->subMonthNoOverflow();
        $servicios = Cita::query()
            ->join('servicios', 'servicios.id', '=', 'citas.servicio_id')
            ->where('citas.estado', '!=', EstadoCita::Cancelada->value)
            ->whereBetween('citas.inicio', [$anterior->startOfMonth(), $anterior->endOfMonth()])
            ->groupBy('servicios.nombre')->orderByDesc('n')->limit(5)
            ->get([DB::raw('servicios.nombre as nombre'), DB::raw('count(*) as n')]);

        return [
            'anio' => $anio,
            'meses' => collect(['E', 'F', 'M', 'A', 'M', 'J', 'J', 'A', 'S', 'O', 'N', 'D'])->map(fn ($l, $i) => ['l' => $l, 'v' => $porMes[$i + 1] ?? 0, 'pct' => round(($porMes[$i + 1] ?? 0) / $max * 100), 'actual' => $i + 1 === now()->month]),
            'servicios' => $servicios,
            'maxServ' => max((int) $servicios->max('n'), 1),
            'mesAnterior' => $anterior->translatedFormat('F'),
        ];
    }
};
?>

<div class="grid gap-[18px] lg:grid-cols-2">
    <x-ui.card class="gap-4 rounded-xl p-[18px]">
        <h2 class="text-[15px] font-semibold">Ingresos mensuales {{ $anio }}</h2>
        <div class="flex h-[200px] items-end gap-2">
            @foreach ($meses as $m)
                <div class="flex h-full flex-1 flex-col items-center justify-end gap-1.5" title="@soles($m['v'])">
                    <div @class(['w-full rounded-t rounded-b-sm', 'bg-brand-100' => $m['actual'], 'bg-brand-300' => ! $m['actual']]) style="height: {{ max($m['pct'], 1) }}%"></div>
                    <span class="text-[11px] text-faint">{{ $m['l'] }}</span>
                </div>
            @endforeach
        </div>
    </x-ui.card>
    <x-ui.card class="gap-3.5 rounded-xl p-[18px]">
        <h2 class="text-[15px] font-semibold">Servicios más vendidos · {{ $mesAnterior }}</h2>
        @forelse ($servicios as $s)
            <div class="flex flex-col gap-1.5 text-sm">
                <div class="flex justify-between"><span>{{ $s->nombre }}</span><span class="font-mono text-[13px] text-muted">{{ $s->n }}</span></div>
                <div class="h-1.5 overflow-hidden rounded-[3px] bg-line-soft"><div class="h-full bg-brand-300" style="width: {{ round($s->n / $maxServ * 100) }}%"></div></div>
            </div>
        @empty
            <span class="text-sm text-muted">Sin citas registradas en {{ $mesAnterior }}.</span>
        @endforelse
    </x-ui.card>
</div>
