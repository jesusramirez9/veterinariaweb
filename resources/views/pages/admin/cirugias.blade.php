<?php

use App\Models\Cirugia;
use App\Support\Auditoria;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Cirugías')] class extends Component {
    public function marcar(int $id, int $paso): void
    {
        abort_unless($paso >= 0 && $paso < count(Cirugia::CHECKLIST), 422);

        DB::transaction(function () use ($id, $paso) {
            $c = Cirugia::with('mascota')->lockForUpdate()->findOrFail($id);
            $check = array_pad($c->checklist ?? [], count(Cirugia::CHECKLIST), false);
            $check[$paso] = ! $check[$paso];
            $c->update(['checklist' => $check]);
            Auditoria::registrar('Clínica', ($check[$paso] ? 'Marcó' : 'Desmarcó').' «'.Cirugia::CHECKLIST[$paso].'» en la cirugía de '.$c->mascota->nombre, $c);
        });
    }

    public function with(): array
    {
        return ['cirugias' => Cirugia::with(['mascota', 'cirujano'])->where('inicio', '>=', today())->orderBy('inicio')->get()];
    }
};
?>

<div class="grid grid-cols-[repeat(auto-fill,minmax(300px,1fr))] gap-3.5">
    @forelse ($cirugias as $c)
        <div class="flex flex-col gap-3.5 rounded-xl border border-line bg-white p-[18px]" wire:key="c-{{ $c->id }}">
            <div class="flex items-center justify-between">
                <span class="font-mono text-[13px]">{{ $c->inicio->isToday() ? 'Hoy' : ucfirst($c->inicio->translatedFormat('D j M')) }} · {{ $c->inicio->format('H:i') }}</span>
                <x-ui.badge :tone="$c->lista() ? 'ok' : 'warn'">{{ $c->lista() ? 'Lista' : $c->listos().'/'.count(\App\Models\Cirugia::CHECKLIST).' requisitos' }}</x-ui.badge>
            </div>
            <div class="flex flex-col gap-0.5"><span class="text-base font-semibold">{{ $c->procedimiento }}</span><span class="text-[13px] text-muted">{{ $c->mascota->nombre }} · {{ $c->mascota->especie }} · {{ $c->cirujano?->name }} · {{ $c->sala }}</span></div>
            <div class="rounded-lg bg-[#f7f5f1] px-3 py-2.5 text-[13px] leading-normal"><strong class="font-semibold">Anestesia:</strong> {{ $c->anestesia }}</div>
            <div class="flex flex-col gap-0.5">
                @foreach (\App\Models\Cirugia::CHECKLIST as $i => $label)
                    @php $ok = (bool) ($c->checklist[$i] ?? false); @endphp
                    <button wire:click="marcar({{ $c->id }}, {{ $i }})" class="flex cursor-pointer items-center gap-2.5 py-1.5 text-left text-sm" role="checkbox" aria-checked="{{ $ok ? 'true' : 'false' }}">
                        <span @class(['grid size-[18px] flex-none place-items-center rounded-[5px] border-[1.5px] text-xs text-white', 'border-brand-500 bg-brand-500' => $ok, 'border-line-2 bg-white' => ! $ok])>{{ $ok ? '✓' : '' }}</span>{{ $label }}
                    </button>
                @endforeach
            </div>
        </div>
    @empty
        <x-ui.card class="col-span-full"><x-ui.empty title="Sin cirugías programadas">Las cirugías agendadas aparecerán aquí con su checklist.</x-ui.empty></x-ui.card>
    @endforelse
</div>
