<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Mensajes con la clínica')] class extends Component {
    #[Validate('required|string|max:1000', as: 'mensaje')]
    public string $borrador = '';

    public function mount(): void
    {
        auth()->user()->conversacion()->update(['no_leidos_cliente' => 0]);
    }

    public function enviar(): void
    {
        $this->validate();
        auth()->user()->conversacionConClinica()->escribir($this->borrador, true, auth()->user(), 'portal');
        $this->reset('borrador');
    }

    public function with(): array
    {
        return ['mensajes' => auth()->user()->conversacion?->mensajes()->get() ?? collect()];
    }
};
?>

<x-layouts::cuenta>
    <h1 class="text-[26px] font-bold tracking-tight">Mensajes con la clínica</h1>
    <section class="flex flex-col overflow-hidden rounded-[14px] border border-line bg-white" wire:poll.20s>
        <div class="flex min-h-80 flex-col gap-2.5 bg-[#faf9f6] p-[18px]">
            @forelse ($mensajes as $m)
                <div @class(['flex max-w-[72%] flex-col gap-[3px] rounded-xl px-[13px] py-2.5 text-sm leading-snug', 'self-end bg-brand-500 text-white' => $m->desde_cliente, 'self-start border border-line bg-white text-ink' => ! $m->desde_cliente]) wire:key="m-{{ $m->id }}">
                    {{ $m->cuerpo }}<span class="self-end text-[11px] opacity-70">{{ $m->desde_cliente ? 'Tú' : 'Clínica' }} · {{ $m->created_at->isToday() ? $m->created_at->format('H:i') : $m->created_at->isoFormat('D MMM HH:mm') }}</span>
                </div>
            @empty
                <span class="m-auto text-sm text-muted">Escríbenos tu consulta y te responderemos en horario de atención.</span>
            @endforelse
        </div>
        <form wire:submit="enviar" class="flex gap-2 border-t border-line p-3">
            <input wire:model="borrador" placeholder="Escribe tu consulta…" aria-label="Mensaje" class="min-w-0 flex-1 rounded-[9px] border border-line-2 px-3 py-2.5 text-[15px] outline-none focus:border-brand-500">
            <x-ui.button type="submit">Enviar</x-ui.button>
        </form>
        @error('borrador') <span class="px-3 pb-2 text-xs text-bad-700">{{ $message }}</span> @enderror
    </section>
    <span class="text-[13px] text-muted">Para emergencias llama al {{ config('clinica.empresa.emergencias') }}. Este chat se responde en horario de atención.</span>
</x-layouts::cuenta>
