<?php

use App\Contracts\FirmaDigital;
use App\Enums\TipoCertificado;
use App\Models\Certificado;
use App\Models\Mascota;
use App\Support\Auditoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Certificados y documentos')] class extends Component {
    public string $tipo = 'viaje';

    public ?int $mascotaId = null;

    /** Certificado emitido que se está viendo (null = borrador nuevo). */
    public ?int $certificadoId = null;

    public function mount(): void
    {
        $this->mascotaId = Mascota::where('nombre', 'Luna')->value('id') ?? Mascota::value('id');
    }

    public function elegirTipo(string $tipo): void
    {
        $this->tipo = TipoCertificado::from($tipo)->value;
        $this->certificadoId = null;
    }

    public function updatedMascotaId(): void
    {
        $this->certificadoId = null;
    }

    public function ver(int $id): void
    {
        $c = Certificado::findOrFail($id);
        [$this->certificadoId, $this->tipo, $this->mascotaId] = [$c->id, $c->tipo->value, $c->mascota_id];
    }

    public function firmar(FirmaDigital $firma): void
    {
        $this->validate([
            'tipo' => ['required', Rule::enum(TipoCertificado::class)],
            'mascotaId' => ['required', 'exists:mascotas,id'],
        ], [], ['mascotaId' => 'paciente']);

        $c = DB::transaction(function () use ($firma) {
            $c = $this->certificadoId
                ? Certificado::lockForUpdate()->findOrFail($this->certificadoId)
                : Certificado::create(['tipo' => $this->tipo, 'mascota_id' => $this->mascotaId]);

            if (! $c->firmado_at) {
                $c->update(['firmado_por' => auth()->id(), 'firmado_at' => now(), 'firma' => $firma->firmar($c->codigo.'|'.$c->tipo->value.'|'.$c->mascota_id, auth()->user())]);
                Auditoria::registrar('Clínica', 'Firmó '.$c->tipo->label().' '.$c->codigo, $c);
            }

            return $c;
        });

        $this->certificadoId = $c->id;
    }

    public function with(): array
    {
        $c = $this->certificadoId ? Certificado::with('firmante')->find($this->certificadoId) : null;

        return [
            'tipos' => TipoCertificado::cases(),
            'emitidos' => Certificado::with('mascota')->latest()->limit(12)->get(),
            'mascotas' => Mascota::with('user')->orderBy('nombre')->get(['id', 'nombre', 'user_id', 'codigo']),
            'm' => $this->mascotaId ? Mascota::with('user')->find($this->mascotaId) : null,
            'cert' => $c,
            'codigo' => $c->codigo ?? 'CERT-'.(max(2040, (int) Certificado::pluck('codigo')->map(fn (string $x) => (int) substr($x, 5))->max()) + 1),
            'tipoActual' => TipoCertificado::from($this->tipo),
        ];
    }
};
?>

<div class="flex flex-col gap-[18px]">
    <div class="flex flex-wrap gap-2.5">
        @foreach ($tipos as $t)
            <button wire:click="elegirTipo('{{ $t->value }}')" @class(['cursor-pointer whitespace-nowrap rounded-lg border px-3.5 py-2 text-[13px]', 'border-ink bg-ink text-white' => $tipo === $t->value, 'border-line-2 bg-white' => $tipo !== $t->value])>{{ $t->label() }}</button>
        @endforeach
    </div>
    <div class="flex flex-wrap items-start gap-[18px]">
        <section class="max-w-[400px] flex-[1_1_300px] overflow-hidden rounded-xl border border-line bg-white">
            <div class="border-b border-line px-[18px] py-3 text-sm font-semibold">Emitidos recientemente</div>
            @foreach ($emitidos as $d)
                <button wire:click="ver({{ $d->id }})" wire:key="d-{{ $d->id }}" @class(['flex w-full cursor-pointer items-center justify-between gap-2.5 border-b border-line-soft px-[18px] py-3 text-left text-sm', 'bg-paper-2' => $cert?->id === $d->id])>
                    <span class="flex min-w-0 flex-col"><span class="font-medium">{{ $d->tipo->label() }}</span><span class="text-[13px] text-muted">{{ $d->mascota->nombre }} · {{ $d->created_at->translatedFormat('d M') }}</span></span>
                    <x-ui.badge :tone="$d->firmado_at ? 'ok' : 'warn'">{{ $d->firmado_at ? 'Firmado' : 'Por firmar' }}</x-ui.badge>
                </button>
            @endforeach
        </section>
        <section class="flex min-w-0 flex-[999_1_420px] flex-col gap-4 rounded-xl border border-line bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <span class="text-[13px] text-muted">Vista previa</span>
                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model.live="mascotaId" aria-label="Paciente" @disabled($cert?->firmado_at) class="rounded-lg border border-line-2 bg-white px-2.5 py-2 text-[13px]">
                        @foreach ($mascotas as $pm) <option value="{{ $pm->id }}">{{ $pm->nombre }} · {{ $pm->user->name }}</option> @endforeach
                    </select>
                    @if ($cert?->firmado_at)
                        <a href="{{ route('certificados.pdf', $cert) }}" class="rounded-lg border border-line-2 bg-white px-3 py-2 text-[13px] text-ink no-underline">Descargar PDF</a>
                    @endif
                    <x-ui.button size="sm" wire:click="firmar" :disabled="(bool) $cert?->firmado_at">{{ $cert?->firmado_at ? 'Firmado' : 'Firmar digitalmente' }}</x-ui.button>
                </div>
            </div>
            @error('mascotaId') <x-ui.alert>{{ $message }}</x-ui.alert> @enderror
            @if ($m)
                @include('pdf._certificado', ['tipo' => $tipoActual, 'm' => $m, 'codigo' => $codigo, 'cert' => $cert, 'firmante' => $cert?->firmante ?? auth()->user()])
            @endif
        </section>
    </div>
</div>
