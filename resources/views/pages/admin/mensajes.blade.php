<?php

use App\Contracts\WhatsApp;
use App\Jobs\EnviarCampana;
use App\Models\Campana;
use App\Models\Conversacion;
use App\Support\Auditoria;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Mensajería')] class extends Component {
    #[Url(as: 'c')]
    public ?int $abierta = null;

    #[Validate('required|string|max:1000', as: 'mensaje')]
    public string $borrador = '';

    public const RESPUESTAS = [
        'Recordatorio de vacuna' => 'Le recordamos que la próxima vacuna vence esta semana. ¿Desea agendar?',
        'Su mascota está lista' => 'Su mascota ya está lista para recoger. ¡Lo esperamos!',
        'Confirmar cita' => '¿Nos confirma su cita de mañana? Responda SÍ o NO.',
    ];

    public function abrir(int $id): void
    {
        $this->abierta = $id;
        $this->resetValidation();
        Conversacion::whereKey($id)->update(['no_leidos_clinica' => 0]);
    }

    public function usar(string $etiqueta): void
    {
        $this->borrador = self::RESPUESTAS[$etiqueta] ?? $this->borrador;
    }

    public function enviar(WhatsApp $whatsapp): void
    {
        $this->validate();
        $c = Conversacion::with('user')->findOrFail($this->abierta);
        $c->escribir($this->borrador, false, auth()->user(), 'whatsapp');

        if ($c->user->phone) {
            $whatsapp->enviar($c->user->phone, $this->borrador);
        }

        $this->reset('borrador');
    }

    public function enviarCampana(int $id): void
    {
        $campana = Campana::whereNull('enviada_at')->findOrFail($id);
        $alcance = $campana->destinatarios()->count();
        $campana->update(['enviada_at' => now(), 'alcance' => $alcance]);
        EnviarCampana::dispatch($campana);
        Auditoria::registrar('Clínica', 'Envió la campaña «'.$campana->nombre.'» a '.$alcance.' clientes', $campana);
    }

    public function with(): array
    {
        $convs = Conversacion::with(['user.mascotas:id,user_id,nombre'])
            ->addSelect(['ultimo' => \App\Models\Mensaje::select('cuerpo')->whereColumn('conversacion_id', 'conversaciones.id')->latest('id')->limit(1)])
            ->orderByDesc('ultimo_mensaje_at')->get();
        $this->abierta ??= $convs->first()?->id;
        $hilo = $convs->firstWhere('id', $this->abierta);

        return [
            'conversaciones' => $convs,
            'hilo' => $hilo,
            'mensajes' => $hilo?->mensajes()->get() ?? collect(),
            'campanas' => Campana::orderBy('id')->get()->each(fn (Campana $c) => $c->setAttribute('alcance', $c->enviada_at ? $c->alcance : $c->destinatarios()->count())),
            'respuestas' => array_keys(self::RESPUESTAS),
        ];
    }
};
?>

<div class="flex flex-col gap-[18px]">
    @php $hora = fn ($t) => $t?->isToday() ? $t->format('H:i') : ($t?->isYesterday() ? 'Ayer' : ucfirst((string) $t?->translatedFormat('D'))); @endphp
    <div class="flex min-h-[480px] flex-wrap overflow-hidden rounded-xl border border-line bg-white" wire:poll.15s>
        <div class="flex flex-[1_1_260px] flex-col border-line md:max-w-[320px] md:border-r">
            @forelse ($conversaciones as $c)
                <button wire:click="abrir({{ $c->id }})" wire:key="cv-{{ $c->id }}" @class(['flex w-full cursor-pointer flex-col gap-[3px] border-b border-line-soft px-4 py-3 text-left', 'bg-paper-2' => $hilo?->id === $c->id])>
                    <span class="flex justify-between gap-2"><span class="text-sm font-semibold">{{ $c->user->name }}</span><span class="text-[11px] text-faint">{{ $hora($c->ultimo_mensaje_at) }}</span></span>
                    <span class="flex items-center justify-between gap-2"><span class="truncate text-[13px] text-muted">{{ $c->ultimo }}</span>@if ($c->no_leidos_clinica)<span class="grid h-[18px] min-w-[18px] flex-none place-items-center rounded-full bg-brand-500 px-1 text-[11px] text-white">{{ $c->no_leidos_clinica }}</span>@endif</span>
                </button>
            @empty
                <div class="p-5 text-sm text-muted">Aún no hay conversaciones.</div>
            @endforelse
        </div>
        <div class="flex min-w-0 flex-[999_1_360px] flex-col">
            @if ($hilo)
                <div class="border-b border-line px-[18px] py-3"><span class="flex flex-col"><span class="text-sm font-semibold">{{ $hilo->user->name }}</span><span class="text-xs text-muted">WhatsApp · {{ $hilo->user->mascotas->pluck('nombre')->implode(', ') }}</span></span></div>
                <div class="flex max-h-[420px] flex-1 flex-col gap-2.5 overflow-auto bg-[#faf9f6] p-[18px]">
                    @foreach ($mensajes as $m)
                        <div @class(['flex max-w-[72%] flex-col gap-[3px] rounded-xl px-3 py-[9px] text-sm leading-snug', 'self-start border border-line bg-white text-ink' => $m->desde_cliente, 'self-end bg-brand-500 text-white' => ! $m->desde_cliente]) wire:key="m-{{ $m->id }}">{{ $m->cuerpo }}<span class="self-end text-[11px] opacity-70">{{ $hora($m->created_at) }}</span></div>
                    @endforeach
                </div>
                <form wire:submit="enviar" class="flex flex-wrap gap-2 border-t border-line p-3">
                    @foreach ($respuestas as $r)
                        <button type="button" wire:click="usar('{{ $r }}')" class="cursor-pointer whitespace-nowrap rounded-full border border-line-2 bg-white px-2.5 py-[5px] text-xs">{{ $r }}</button>
                    @endforeach
                    <div class="flex w-full gap-2">
                        <input wire:model="borrador" placeholder="Escribe un mensaje…" aria-label="Mensaje" class="min-w-0 flex-1 rounded-lg border border-line-2 px-3 py-[9px] text-sm outline-none focus:border-brand-500">
                        <x-ui.button type="submit" size="sm">Enviar</x-ui.button>
                    </div>
                    @error('borrador') <span class="text-xs text-bad-700">{{ $message }}</span> @enderror
                </form>
            @endif
        </div>
    </div>

    <x-ui.card class="gap-3 rounded-xl p-[18px]">
        <h2 class="text-[15px] font-semibold">Campañas y segmentos</h2>
        <div class="overflow-x-auto">
            @foreach ($campanas as $c)
                <div class="grid min-w-[560px] grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_90px_auto] items-center gap-3 border-b border-line-soft py-2 text-sm" wire:key="cp-{{ $c->id }}">
                    <span class="flex flex-col"><span class="font-medium">{{ $c->nombre }}</span><span class="text-[13px] text-muted">{{ $c->segmento }}</span></span>
                    <span class="text-[13px] text-muted">{{ $c->canal }}</span>
                    <span class="font-mono text-[13px]">{{ $c->alcance }} cl.</span>
                    @if ($c->enviada_at)
                        <x-ui.badge tone="ok">Enviada</x-ui.badge>
                    @else
                        <button wire:click="enviarCampana({{ $c->id }})" wire:confirm="¿Enviar la campaña a {{ $c->alcance }} clientes por {{ $c->canal }}?" class="cursor-pointer whitespace-nowrap rounded-[7px] border border-ink bg-white px-3 py-1.5 text-[13px] font-semibold">Enviar</button>
                    @endif
                </div>
            @endforeach
        </div>
    </x-ui.card>
</div>
