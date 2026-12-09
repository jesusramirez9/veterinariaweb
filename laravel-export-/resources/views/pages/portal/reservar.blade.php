<?php

use App\Enums\EstadoCita;
use App\Models\Cita;
use App\Models\Servicio;
use App\Models\Sucursal;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Reservar cita')] class extends Component {
    public int $step = 0;
    public ?int $mascota_id = null;
    public ?int $servicio_id = null;
    public ?int $sucursal_id = null;
    public ?string $dia = null;
    public ?string $hora = null;
    public string $motivo = '';
    public ?string $codigo = null;

    #[Url(as: 'cita')]
    public ?int $reprogramar = null;

    public function mount(): void
    {
        $this->sucursal_id = Sucursal::value('id');
        if ($this->reprogramar) {
            $cita = $this->citaOriginal();
            abort_unless($cita && $cita->estado->activa(), 404);
            [$this->mascota_id, $this->servicio_id, $this->sucursal_id, $this->step] = [$cita->mascota_id, $cita->servicio_id, $cita->sucursal_id ?? $this->sucursal_id, 2];
        }
    }

    private function citaOriginal(): ?Cita
    {
        return Cita::whereHas('mascota', fn ($q) => $q->where('user_id', auth()->id()))->find($this->reprogramar);
    }

    #[Computed]
    public function servicio(): ?Servicio { return Servicio::find($this->servicio_id); }

    #[Computed]
    public function dias(): array
    {
        return collect(range(1, 10))->map(fn ($i) => CarbonImmutable::today()->addDays($i))
            ->reject(fn ($d) => $d->isSunday())->take(6)->values()->all();
    }

    #[Computed]
    public function ocupados(): array
    {
        if (! $this->dia) {
            return [];
        }

        return Cita::whereDate('inicio', $this->dia)
            ->when(! $this->servicio?->es_teleconsulta, fn ($q) => $q->where('sucursal_id', $this->sucursal_id))
            ->whereNotIn('estado', [EstadoCita::Cancelada])
            ->when($this->reprogramar, fn ($q) => $q->whereKeyNot($this->reprogramar))
            ->get()->map(fn ($c) => $c->inicio->format('H:i'))->all();
    }

    public function pickSucursal(int $id): void { [$this->sucursal_id, $this->hora] = [$id, null]; }

    public function pickDia(string $iso): void { [$this->dia, $this->hora] = [$iso, null]; }

    public function next(): void
    {
        $ok = match ($this->step) {
            0 => (bool) auth()->user()->mascotas()->find($this->mascota_id),
            1 => (bool) $this->servicio,
            2 => $this->dia && $this->hora && ! in_array($this->hora, $this->ocupados, true),
            default => true,
        };
        if (! $ok) {
            return;
        }
        $this->step === 3 ? $this->confirm() : $this->step++;
    }

    public function back(): void
    {
        if ($this->step === 0 || ($this->reprogramar && $this->step === 2)) {
            $this->redirectRoute('cuenta.citas', navigate: true);

            return;
        }
        $this->step--;
    }

    private function confirm(): void
    {
        $data = [
            'mascota_id' => $this->mascota_id, 'servicio_id' => $this->servicio_id,
            'sucursal_id' => $this->servicio->es_teleconsulta ? null : $this->sucursal_id,
            'inicio' => $this->dia.' '.$this->hora, 'duracion_min' => $this->servicio->duracion_min,
            'estado' => EstadoCita::Pendiente, 'canal' => 'web', 'motivo' => $this->motivo ?: null,
        ];
        $cita = $this->reprogramar ? tap($this->citaOriginal())->update($data) : Cita::create($data);
        // auth()->user()->notify(new \App\Notifications\CitaConfirmada($cita));
        $this->codigo = 'CITA-'.$cita->id;
    }
};
?>

<div class="flex flex-col gap-7">
@if ($codigo)
    <section class="mx-auto my-6 flex max-w-[560px] flex-col items-center gap-3.5 rounded-2xl border border-line bg-white p-9 text-center">
        <span class="grid size-[52px] place-items-center rounded-full bg-ok-50 text-2xl font-bold text-ok-700">✓</span>
        <h1 class="text-[26px] font-bold tracking-tight">{{ $reprogramar ? 'Cita reprogramada' : '¡Cita reservada!' }}</h1>
        <p class="text-[15px] leading-relaxed text-ink-3">Te enviaremos un recordatorio por WhatsApp 24 horas antes. Puedes cancelar o reprogramar desde Mis citas.</p>
        <span class="rounded-lg bg-[#f7f5f1] px-3.5 py-2 font-mono text-sm">{{ $codigo }}</span>
        <x-ui.button :href="route('cuenta.citas')">Ver mis citas</x-ui.button>
    </section>
@else
    @if ($reprogramar)
        <x-ui.alert tone="warn" class="max-w-[560px]">Reprogramando tu cita. Elige la nueva sede, día y hora.</x-ui.alert>
    @endif
    <div class="flex flex-col gap-1.5">
        <span class="text-[13px] text-faint">Paso {{ $step + 1 }} de 4</span>
        <h1 class="text-[28px] font-bold tracking-tight">{{ ['¿Para quién es la cita?', 'Elige el servicio', 'Sede, día y hora', 'Confirma tu reserva'][$step] }}</h1>
    </div>
    <div class="max-w-[520px]"><x-ui.steps :total="4" :current="$step" /></div>

    @if ($step === 0)
        <div class="grid grid-cols-[repeat(auto-fill,minmax(240px,1fr))] gap-3">
            @forelse (auth()->user()->mascotas as $m)
                <button wire:click="$set('mascota_id', {{ $m->id }})" @class(['flex items-center gap-3.5 rounded-[14px] border-[1.5px] bg-white p-4 text-left', 'border-brand-500' => $mascota_id === $m->id, 'border-line' => $mascota_id !== $m->id])>
                    <x-ui.placeholder class="size-[52px] flex-none rounded-full" />
                    <span class="flex flex-col"><span class="text-base font-semibold">{{ $m->nombre }}</span><span class="text-[13px] text-muted">{{ $m->especie }} · {{ $m->raza }} · {{ $m->edad() }}</span></span>
                </button>
            @empty
                <x-ui.empty title="Aún no registraste mascotas" action="Agregar mascota" :href="route('cuenta.mascotas')">Registra a tu mascota para reservarle una cita.</x-ui.empty>
            @endforelse
        </div>
    @elseif ($step === 1)
        <div class="grid grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-3">
            @foreach (\App\Models\Servicio::where('activo', true)->get() as $s)
                <button wire:click="$set('servicio_id', {{ $s->id }})" @class(['flex flex-col gap-1 rounded-[14px] border-[1.5px] bg-white px-[18px] py-4 text-left', 'border-brand-500' => $servicio_id === $s->id, 'border-line' => $servicio_id !== $s->id])>
                    <span class="flex justify-between gap-2"><span class="text-[15px] font-semibold">{{ $s->nombre }}</span><span class="font-mono text-sm">@soles($s->precio)</span></span>
                    <span class="text-[13px] text-muted">{{ $s->detalle }}</span>
                </button>
            @endforeach
        </div>
    @elseif ($step === 2)
        @if ($this->servicio?->es_teleconsulta)
            <span class="text-sm text-ink-3">La teleconsulta es por videollamada desde tu celular o computadora. Elige día y hora.</span>
        @else
            <div class="flex flex-wrap gap-2">
                @foreach (\App\Models\Sucursal::all() as $s)
                    <button wire:click="pickSucursal({{ $s->id }})" @class(['whitespace-nowrap rounded-[9px] border-[1.5px] bg-white px-3.5 py-[9px] text-sm', 'border-brand-500' => $sucursal_id === $s->id, 'border-line' => $sucursal_id !== $s->id])>{{ $s->nombre }}</button>
                @endforeach
            </div>
        @endif
        <div class="grid grid-cols-[repeat(auto-fill,minmax(90px,1fr))] gap-2">
            @foreach ($this->dias as $d)
                @php $iso = $d->toDateString(); @endphp
                <button wire:click="pickDia('{{ $iso }}')" @class(['flex flex-col items-center gap-0.5 rounded-[10px] border-[1.5px] px-1.5 py-3', 'border-brand-500 bg-brand-500 text-white' => $dia === $iso, 'border-line bg-white' => $dia !== $iso])>
                    <span class="text-xs capitalize">{{ $d->locale('es')->isoFormat('ddd') }}</span><span class="text-xl font-semibold">{{ $d->day }}</span>
                </button>
            @endforeach
        </div>
        <div class="grid grid-cols-[repeat(auto-fill,minmax(88px,1fr))] gap-2">
            @foreach (config('clinica.horarios') as $h)
                @php $taken = ! $dia || in_array($h, $this->ocupados, true); @endphp
                <button wire:click="$set('hora', '{{ $h }}')" @disabled($taken) @class(['rounded-[9px] border-[1.5px] px-1.5 py-2.5 font-mono text-sm',
                    'border-brand-500 bg-brand-500 text-white' => $hora === $h,
                    'border-line bg-line-soft text-[#b8b2a7] line-through' => $taken && $dia,
                    'border-line bg-line-soft text-[#b8b2a7]' => ! $dia,
                    'border-line bg-white' => ! $taken && $hora !== $h])>{{ $h }}</button>
            @endforeach
        </div>
    @else
        <x-ui.card class="max-w-[560px]">
            @foreach ([
                'Mascota' => auth()->user()->mascotas()->find($mascota_id)?->nombre,
                'Servicio' => $this->servicio->nombre.' · S/ '.number_format($this->servicio->precio, 2),
                'Sede' => $this->servicio->es_teleconsulta ? 'Videollamada (recibirás el enlace por correo y WhatsApp)' : \App\Models\Sucursal::find($sucursal_id)?->nombre,
                'Fecha y hora' => \Carbon\Carbon::parse($dia)->locale('es')->isoFormat('ddd D MMM').' · '.$hora,
            ] as $k => $v)
                <div class="flex justify-between gap-3 border-b border-line-soft py-1.5 text-[15px]"><span class="text-muted">{{ $k }}</span><span class="text-right font-medium">{{ $v }}</span></div>
            @endforeach
            <x-ui.textarea label="Motivo o comentarios (opcional)" name="motivo" wire:model="motivo" placeholder="Ej. Se rasca mucho las orejas desde hace una semana" />
            <span class="text-[13px] text-muted">El pago se realiza en la clínica. Puedes cancelar sin costo hasta 4 horas antes.</span>
        </x-ui.card>
    @endif

    <div class="flex max-w-[560px] justify-between gap-2.5">
        <x-ui.button variant="secondary" wire:click="back">{{ $step === 0 || ($reprogramar && $step === 2) ? 'Cancelar' : '‹ Atrás' }}</x-ui.button>
        <x-ui.button wire:click="next">{{ $step === 3 ? ($reprogramar ? 'Confirmar nuevo horario' : 'Confirmar cita') : 'Continuar' }}</x-ui.button>
    </div>
@endif
</div>
