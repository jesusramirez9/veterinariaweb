<?php

use App\Models\Reclamacion;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Libro de Reclamaciones')] class extends Component {
    #[Validate('required|max:120')] public string $nombre = '';
    #[Validate('required|digits_between:8,12')] public string $documento = '';
    #[Validate('required|max:255')] public string $domicilio = '';
    #[Validate('required|max:20')] public string $telefono = '';
    #[Validate('required|email')] public string $email = '';
    #[Validate('nullable|max:120')] public string $apoderado = '';
    #[Validate('in:producto,servicio')] public string $bien = 'servicio';
    #[Validate('required|max:255')] public string $descripcion_bien = '';
    #[Validate('nullable|numeric|min:0')] public ?string $monto = null;
    #[Validate('in:reclamo,queja')] public string $tipo = 'reclamo';
    #[Validate('required|max:3000')] public string $detalle = '';
    #[Validate('required|max:1000')] public string $pedido = '';
    #[Validate('accepted', message: 'Debes aceptar la declaración para enviar la hoja.')] public bool $acepto = false;

    public ?string $numero = null;

    public function enviar(): void
    {
        $data = $this->validate();
        unset($data['acepto']);
        $r = Reclamacion::create($data);
        // Mail::to($r->email)->send(new \App\Mail\ConstanciaReclamacion($r));
        $this->numero = $r->numero;
    }
};
?>

<x-ui.card class="mx-auto w-full max-w-[760px] p-8">
    <div class="flex flex-col gap-1.5 border-b-2 border-ink pb-3.5">
        <h1 class="text-[26px] font-bold tracking-tight">Libro de Reclamaciones</h1>
        <span class="text-sm text-ink-3">Clínica Veterinaria Huellas S.A.C. · RUC 20612345678 · Av. Arequipa 1450, Lince, Lima</span>
        <span class="font-mono text-xs text-muted">{{ now()->format('d/m/Y') }}</span>
    </div>
    @if ($numero)
        <x-ui.alert tone="ok" class="p-4 text-[15px]">Registramos tu hoja de reclamación <strong>N.° {{ $numero }}</strong>. Te enviamos una copia a tu correo y te responderemos en un plazo máximo de 15 días hábiles.</x-ui.alert>
        <x-ui.button variant="secondary" :href="route('inicio')" class="self-start">Volver al inicio</x-ui.button>
    @else
        <form wire:submit="enviar" class="flex flex-col gap-[18px]">
            <span class="text-[15px] font-semibold">1. Identificación del consumidor</span>
            <div class="grid gap-3 sm:grid-cols-2">
                <x-ui.input label="Nombre completo" name="nombre" wire:model="nombre" />
                <x-ui.input label="DNI / CE" name="documento" wire:model="documento" />
                <x-ui.input label="Domicilio" name="domicilio" wire:model="domicilio" />
                <x-ui.input label="Teléfono" name="telefono" wire:model="telefono" />
                <x-ui.input label="Correo electrónico" name="email" type="email" wire:model="email" />
                <x-ui.input label="Padre, madre o apoderado (si es menor de edad)" name="apoderado" wire:model="apoderado" />
            </div>
            <span class="text-[15px] font-semibold">2. Identificación del bien contratado</span>
            <div class="flex gap-[18px] text-sm">
                <label class="flex items-center gap-2"><input type="radio" wire:model="bien" value="producto" class="accent-brand-500">Producto</label>
                <label class="flex items-center gap-2"><input type="radio" wire:model="bien" value="servicio" class="accent-brand-500">Servicio</label>
            </div>
            <div class="grid gap-3 sm:grid-cols-[minmax(0,2fr)_minmax(140px,1fr)]">
                <x-ui.input label="Descripción" name="descripcion_bien" wire:model="descripcion_bien" placeholder="Ej. Consulta general del 02/12/2026" />
                <x-ui.input label="Monto reclamado (S/)" name="monto" wire:model="monto" inputmode="decimal" />
            </div>
            <span class="text-[15px] font-semibold">3. Detalle de la reclamación</span>
            <div class="flex flex-col gap-2 text-sm">
                <label class="flex items-start gap-2 leading-snug"><input type="radio" wire:model="tipo" value="reclamo" class="mt-1 accent-brand-500"><span><strong>Reclamo:</strong> disconformidad con los productos o servicios adquiridos.</span></label>
                <label class="flex items-start gap-2 leading-snug"><input type="radio" wire:model="tipo" value="queja" class="mt-1 accent-brand-500"><span><strong>Queja:</strong> malestar por la atención recibida, no relacionado con el producto o servicio.</span></label>
            </div>
            <x-ui.textarea label="Detalle" name="detalle" wire:model="detalle" rows="4" />
            <x-ui.textarea label="Pedido del consumidor" name="pedido" wire:model="pedido" rows="2" />
            <x-ui.checkbox name="acepto" wire:model="acepto">Declaro que los datos consignados son verdaderos. La formulación del reclamo no impide acudir a otras vías de solución de controversias ni es requisito previo para interponer una denuncia ante Indecopi.</x-ui.checkbox>
            <x-ui.button type="submit" size="lg" class="self-start">Enviar hoja de reclamación</x-ui.button>
        </form>
    @endif
</x-ui.card>
