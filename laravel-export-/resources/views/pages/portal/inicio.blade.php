<?php

use App\Models\Servicio;
use App\Models\Sucursal;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Inicio')] class extends Component {
    public function with(): array
    {
        return [
            'sucursales' => Sucursal::all(),
            'servicios' => [
                ['Consultas y medicina general', 'Diagnóstico, control de peso y seguimiento de enfermedades crónicas.', 450],
                ['Vacunación y desparasitación', 'Calendario completo para perros y gatos con carnet digital.', 40],
                ['Cirugía', 'Esterilizaciones, cirugía de tejidos blandos y odontología.', 380],
                ['Laboratorio e imágenes', 'Análisis de sangre, radiografía y ecografía en la misma clínica.', 120],
                ['Peluquería', 'Baño, corte y deslanado con productos hipoalergénicos.', 85],
                ['Emergencias 24 h', 'Atención inmediata en sede Centro, todos los días.', 900],
            ],
        ];
    }
};
?>

<div class="flex flex-col gap-7">
    <section class="flex flex-wrap items-center gap-8">
        <div class="flex flex-[1_1_380px] flex-col gap-[18px]">
            <span class="text-[13px] font-semibold uppercase tracking-[.06em] text-brand-600">Lince · Miraflores · Surco</span>
            <h1 class="text-balance text-[clamp(34px,5vw,52px)] font-bold leading-[1.05] tracking-[-.025em]">Cuidamos a tu mascota como parte de la familia</h1>
            <p class="max-w-[520px] text-pretty text-[17px] leading-relaxed text-[#4a463f]">Reserva tu cita en línea, revisa el carnet de vacunas de tus mascotas y compra alimentos y accesorios con recojo en tienda o delivery.</p>
            <div class="flex flex-wrap gap-2.5">
                <x-ui.button size="lg" :href="route('reservar')">Reservar cita</x-ui.button>
                <x-ui.button size="lg" variant="secondary" :href="route('tienda')" class="font-semibold">Ver tienda</x-ui.button>
            </div>
            <div class="flex flex-wrap gap-6 pt-1.5 text-sm text-ink-3">
                <span><strong class="text-ink">Emergencias 24 h</strong> · 01 445 2020</span>
                <span><strong class="text-ink">WhatsApp</strong> · 987 654 321</span>
            </div>
        </div>
        <x-ui.placeholder label="foto: veterinaria con perro en consulta" class="aspect-[5/4] flex-[1_1_360px] rounded-[18px] text-xs" />
    </section>

    <section class="flex flex-col gap-4">
        <h2 class="text-2xl font-semibold tracking-tight">Servicios</h2>
        <div class="grid grid-cols-[repeat(auto-fill,minmax(240px,1fr))] gap-3.5">
            @foreach ($servicios as [$nombre, $desc, $precio])
                <div class="flex flex-col gap-2 rounded-[14px] border border-line bg-white p-[18px]">
                    <span class="text-base font-semibold">{{ $nombre }}</span>
                    <span class="text-pretty text-sm leading-normal text-ink-3">{{ $desc }}</span>
                    <span class="mt-auto pt-1.5 text-[13px] text-faint">Desde <span class="font-mono text-ink">@soles($precio)</span></span>
                </div>
            @endforeach
        </div>
    </section>

    <section class="flex flex-col gap-4">
        <h2 class="text-2xl font-semibold tracking-tight">Sucursales</h2>
        <div class="grid grid-cols-[repeat(auto-fill,minmax(280px,1fr))] gap-3.5">
            @foreach ($sucursales as $s)
                <div class="flex flex-col overflow-hidden rounded-[14px] border border-line bg-white">
                    <x-ui.placeholder label="mapa / fachada" class="aspect-[16/7]" />
                    <div class="flex flex-col gap-1 px-[18px] py-4">
                        <span class="text-base font-semibold">{{ $s->nombre }}</span>
                        <span class="text-sm text-ink-3">{{ $s->direccion }}</span>
                        <span class="text-[13px] text-faint">{{ $s->horario }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</div>
