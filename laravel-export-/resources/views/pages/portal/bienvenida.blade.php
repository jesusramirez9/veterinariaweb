<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Bienvenida')] class extends Component {
    #[Validate('required|max:60')] public string $nombre = '';
    #[Validate('required|in:Perro,Gato,Ave,Conejo,Otro')] public string $especie = 'Perro';
    #[Validate('nullable|max:60')] public string $raza = '';
    #[Validate('nullable|date|before_or_equal:today')] public ?string $nacimiento = null;

    public function guardar(): void
    {
        auth()->user()->mascotas()->create([...$this->validate(), 'raza' => $this->raza ?: 'Mestizo']);
        $this->redirectRoute('cuenta.resumen', navigate: true);
    }
};
?>

<x-ui.card class="mx-auto my-4 w-full max-w-[560px] p-8">
    <div class="flex flex-col gap-1.5">
        <h1 class="text-[26px] font-bold tracking-tight">¡Cuenta verificada!</h1>
        <p class="text-sm leading-relaxed text-ink-3">Registra a tu primera mascota para poder reservarle citas. Puedes hacerlo más tarde desde tu cuenta.</p>
    </div>
    <div class="grid gap-3 sm:grid-cols-2">
        <x-ui.input label="Nombre" name="nombre" wire:model="nombre" placeholder="Luna" />
        <x-ui.select label="Especie" name="especie" wire:model="especie">@foreach (['Perro', 'Gato', 'Ave', 'Conejo', 'Otro'] as $e)<option>{{ $e }}</option>@endforeach</x-ui.select>
        <x-ui.input label="Raza" name="raza" wire:model="raza" placeholder="Golden Retriever" />
        <x-ui.input label="Fecha de nacimiento" name="nacimiento" type="date" wire:model="nacimiento" />
    </div>
    <div class="flex justify-between gap-2.5">
        <x-ui.button variant="secondary" :href="route('cuenta.resumen')">Omitir</x-ui.button>
        <x-ui.button wire:click="guardar">Guardar y continuar</x-ui.button>
    </div>
</x-ui.card>
