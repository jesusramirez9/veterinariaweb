<?php

use App\Models\Ajuste;
use App\Models\Servicio;
use App\Support\Auditoria;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Configuración')] class extends Component {
    public function alternar(string $clave): void
    {
        abort_unless(array_key_exists($clave, config('clinica.recordatorios')), 404);

        $valores = $this->recordatorios();
        $valores[$clave] = ! ($valores[$clave] ?? false);
        Ajuste::guardar('recordatorios', $valores);
        Auditoria::registrar('Clínica', ($valores[$clave] ? 'Activó' : 'Desactivó').' el recordatorio «'.config('clinica.recordatorios.'.$clave)[0].'»');
    }

    /** @return array<string, bool> */
    private function recordatorios(): array
    {
        $guardados = (array) Ajuste::valor('recordatorios', []);

        return collect(config('clinica.recordatorios'))->mapWithKeys(fn ($r, $k) => [$k => (bool) ($guardados[$k] ?? $r[2])])->all();
    }

    public function with(): array
    {
        return [
            'servicios' => Servicio::where('activo', true)->orderBy('id')->get(),
            'estados' => $this->recordatorios(),
            'recordatorios' => config('clinica.recordatorios'),
        ];
    }
};
?>

<div class="grid gap-[18px] lg:grid-cols-2">
    <x-ui.card class="gap-3 rounded-xl p-[18px]">
        <h2 class="text-[15px] font-semibold">Servicios y tarifas</h2>
        @foreach ($servicios as $s)
            <div class="flex justify-between border-b border-line-soft py-2 text-sm"><span>{{ $s->nombre }}</span><span class="font-mono text-[13px]">@soles($s->precio)</span></div>
        @endforeach
    </x-ui.card>
    <x-ui.card class="gap-3 rounded-xl p-[18px]">
        <h2 class="text-[15px] font-semibold">Recordatorios automáticos</h2>
        @foreach ($recordatorios as $clave => [$nombre, $detalle])
            <div class="flex items-center justify-between gap-3 border-b border-line-soft py-2 text-sm">
                <span class="flex flex-col"><span>{{ $nombre }}</span><span class="text-xs text-faint">{{ $detalle }}</span></span>
                <x-ui.toggle :on="$estados[$clave]" wire:click="alternar('{{ $clave }}')" role="switch" aria-checked="{{ $estados[$clave] ? 'true' : 'false' }}" aria-label="{{ $nombre }}" />
            </div>
        @endforeach
    </x-ui.card>
</div>
