<?php

use App\Enums\NivelTriaje;
use App\Models\Emergencia;
use App\Models\Mascota;
use App\Support\Auditoria;
use App\Support\SucursalActiva;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Emergencias')] class extends Component {
    public bool $formulario = false;

    public ?int $mascotaId = null;

    public int $nivel = 1;

    public string $motivo = '';

    public string $signos = '';

    public function registrar(): void
    {
        $this->validate([
            'mascotaId' => ['required', 'exists:mascotas,id'],
            'nivel' => ['required', Rule::enum(NivelTriaje::class)],
            'motivo' => ['required', 'string', 'max:200'],
            'signos' => ['nullable', 'string', 'max:120'],
        ], [], ['mascotaId' => 'paciente', 'nivel' => 'nivel de triaje', 'signos' => 'signos vitales']);

        $e = Emergencia::create([
            'mascota_id' => $this->mascotaId, 'sucursal_id' => SucursalActiva::id(), 'nivel' => $this->nivel,
            'motivo' => $this->motivo, 'signos' => $this->signos ?: null, 'llegada_at' => now(),
        ]);
        Auditoria::registrar('Clínica', 'Registró la llegada de '.$e->mascota->nombre.' a emergencias ('.$e->nivel->corto().')', $e);

        $this->reset('formulario', 'mascotaId', 'motivo', 'signos');
        $this->nivel = 1;
    }

    public function atender(int $id): void
    {
        $e = Emergencia::with('mascota')->whereNull('atendida_at')->findOrFail($id);
        $e->update(['veterinario_id' => auth()->id(), 'atendida_at' => now()]);
        Auditoria::registrar('Clínica', 'Atendió la emergencia de '.$e->mascota->nombre.' ('.$e->nivel->corto().')', $e);
    }

    public function with(): array
    {
        return [
            'niveles' => NivelTriaje::cases(),
            'mascotas' => $this->formulario ? Mascota::with('user:id,name')->orderBy('nombre')->get(['id', 'nombre', 'especie', 'user_id']) : collect(),
            'emergencias' => Emergencia::with(['mascota.user', 'veterinario'])
                ->where('sucursal_id', SucursalActiva::id())
                ->where(fn ($q) => $q->whereNull('atendida_at')->orWhereDate('llegada_at', today()))
                ->orderBy('nivel')->orderBy('llegada_at')->get(),
        ];
    }
};
?>

<div class="flex flex-col gap-[18px]" wire:poll.30s>
    <div class="flex flex-wrap items-center gap-2.5">
        @foreach ($niveles as $n)
            <span class="flex items-center gap-2 whitespace-nowrap rounded-full border border-line bg-white px-3 py-1.5 text-[13px]"><span class="size-2.5 rounded-full" style="background: {{ $n->color() }}"></span>{{ $n->label() }}</span>
        @endforeach
        <span class="flex-1"></span>
        <x-ui.button size="sm" wire:click="('formulario')">{{ $formulario ? 'Cerrar' : 'Registrar llegada' }}</x-ui.button>
    </div>
    @if ($formulario)
        <form wire:submit="registrar" class="grid gap-3 rounded-xl border border-line bg-white p-[18px] md:grid-cols-2">
            <x-ui.select label="Paciente" name="mascotaId" wire:model="mascotaId">
                <option value="">Elige al paciente…</option>
                @foreach ($mascotas as $m) <option value="{{ $m->id }}">{{ $m->nombre }} · {{ $m->especie }} · {{ $m->user->name }}</option> @endforeach
            </x-ui.select>
            <fieldset class="flex flex-col gap-1.5 text-[13px] text-ink-3">
                <legend class="pb-1.5">Nivel de triaje</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach ($niveles as $n)
                        <label @class(['flex cursor-pointer items-center gap-2 rounded-full border px-3 py-2 text-[13px] text-ink', 'border-ink' => $nivel === $n->value, 'border-line-2' => $nivel !== $n->value])>
                            <input type="radio" wire:model.live="nivel" value="{{ $n->value }}" class="sr-only"><span class="size-2.5 rounded-full" style="background: {{ $n->color() }}"></span>{{ $n->corto() }}
                        </label>
                    @endforeach
                </div>
                @error('nivel') <span class="text-xs text-bad-700">{{ $message }}</span> @enderror
            </fieldset>
            <x-ui.input label="Motivo" name="motivo" wire:model="motivo" placeholder="Ej. Ingirió chocolate hace 1 hora" />
            <x-ui.input label="Signos vitales" name="signos" wire:model="signos" placeholder="Ej. FC 140 · T 39.6 °C" />
            <div class="md:col-span-2"><x-ui.button type="submit">Registrar en sala de emergencias</x-ui.button></div>
        </form>
    @endif
    <div class="flex flex-col gap-2.5">
        @forelse ($emergencias as $e)
            @php $espera = (int) $e->llegada_at->diffInMinutes($e->atendida_at ?? now()); @endphp
            <div class="grid grid-cols-[6px_minmax(0,1fr)_auto] overflow-hidden rounded-xl border border-line bg-white" wire:key="e-{{ $e->id }}">
                <span style="background: {{ $e->nivel->color() }}"></span>
                <div class="flex min-w-0 flex-col gap-1 px-[18px] py-3.5">
                    <span class="flex flex-wrap items-baseline gap-2.5">
                        <span class="text-[15px] font-semibold">{{ $e->mascota->nombre }} · {{ $e->mascota->especie }}</span>
                        <span class="text-[13px] text-muted">{{ $e->mascota->user->name }}</span>
                        <span class="text-xs font-semibold" style="color: {{ $e->nivel->color() }}">{{ $e->nivel->corto() }}</span>
                    </span>
                    <span class="text-sm text-ink-2">{{ $e->motivo }}</span>
                    <span class="text-[13px] text-muted">Llegó {{ $e->llegada_at->format('H:i') }} · espera {{ $espera < 60 ? $espera.' min' : intdiv($espera, 60).' h '.($espera % 60).' min' }} · {{ $e->signos }}</span>
                </div>
                <div class="flex items-center px-[18px] py-3.5">
                    @if ($e->atendida_at)
                        <x-ui.badge tone="info">En atención · {{ $e->veterinario?->name }}</x-ui.badge>
                    @else
                        <x-ui.button size="sm" wire:click="atender({{ $e->id }})">Atender</x-ui.button>
                    @endif
                </div>
            </div>
        @empty
            <x-ui.card><x-ui.empty title="Sin emergencias">No hay pacientes en sala de emergencias.</x-ui.empty></x-ui.card>
        @endforelse
    </div>
</div>
