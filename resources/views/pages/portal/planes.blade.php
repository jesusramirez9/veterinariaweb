<?php

use App\Models\Plan;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Planes de salud')] class extends Component {
    #[Url(as: 'plan')]
    public ?string $elegido = null;

    public ?int $mascotaId = null;

    public function contratar(string $slug): void
    {
        if (! auth()->check()) {
            session()->put('url.intended', route('planes', ['plan' => $slug]));
            $this->redirectRoute('login', navigate: true);

            return;
        }
        $this->elegido = Plan::where('slug', $slug)->firstOrFail()->slug;
    }

    public function with(): array
    {
        $mascotas = auth()->user()?->mascotas()->get(['id', 'nombre']) ?? collect();
        $this->mascotaId ??= old('mascota_id') ? (int) old('mascota_id') : $mascotas->first()?->id;

        return [
            'planes' => Plan::orderBy('precio')->get(),
            'plan' => $this->elegido ? Plan::where('slug', $this->elegido)->first() : null,
            'mascotas' => $mascotas,
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    @if ($codigo = session('plan_activado'))
        <section class="mx-auto flex w-full max-w-[560px] flex-col items-center gap-3 rounded-[14px] border border-line bg-white p-8 text-center">
            <span class="grid size-12 place-items-center rounded-full bg-ok-50 text-xl text-ok-700">✓</span>
            <h1 class="text-[26px] font-bold tracking-tight">¡Plan activado!</h1>
            <p class="text-[15px] leading-relaxed text-ink-3">Tu plan de salud ya está activo. Puedes ver los beneficios y su uso en Mi plan.</p>
            <span class="font-mono text-[13px] text-muted">{{ $codigo }}</span>
            <x-ui.button :href="route('cuenta.plan')">Ver mi plan</x-ui.button>
        </section>
    @else
        <div class="flex max-w-[640px] flex-col gap-2"><h1 class="text-[32px] font-bold tracking-tight">Planes de salud</h1><span class="text-base leading-normal text-ink-3">Una cuota mensual que cubre la prevención de tu mascota. Sin permanencia mínima; cancela cuando quieras.</span></div>
        <div class="grid grid-cols-[repeat(auto-fit,minmax(260px,1fr))] gap-4">
            @foreach ($planes as $pl)
                <div @class(['flex flex-col gap-3.5 rounded-2xl border-[1.5px] bg-white p-[22px]', 'border-brand-500' => $pl->popular || $plan?->id === $pl->id, 'border-line' => ! $pl->popular && $plan?->id !== $pl->id]) wire:key="pl-{{ $pl->id }}">
                    <div class="flex items-center justify-between gap-2"><span class="text-[19px] font-bold">{{ $pl->nombre }}</span>@if ($pl->popular)<x-ui.badge tone="brand" class="font-semibold">Más elegido</x-ui.badge>@endif</div>
                    <span class="text-sm text-muted">{{ $pl->para }}</span>
                    <span class="flex items-baseline gap-1.5"><span class="font-mono text-[28px] font-medium">S/ {{ rtrim(rtrim(number_format((float) $pl->precio, 2), '0'), '.') }}</span><span class="text-sm text-muted">/ mes</span></span>
                    <div class="flex flex-col gap-2 border-t border-line-soft pt-3 text-sm">
                        @foreach ($pl->beneficios as $b) <span class="flex gap-2"><span class="font-bold text-brand-500">✓</span>{{ $b }}</span> @endforeach
                    </div>
                    <x-ui.button class="mt-auto" wire:click="contratar('{{ $pl->slug }}')">Contratar</x-ui.button>
                </div>
            @endforeach
        </div>

        @if ($plan)
            <form method="POST" action="{{ route('planes.suscribir', $plan) }}" class="flex max-w-[640px] flex-col gap-3.5 rounded-[14px] border border-line bg-white p-[22px]" x-data>
                @csrf
                <span class="text-[17px] font-semibold">Contratar {{ $plan->nombre }}</span>
                @if ($mascotas->isEmpty())
                    <x-ui.empty title="Primero registra a tu mascota" action="Agregar mascota" :href="route('cuenta.mascotas')">Necesitamos saber para qué mascota es el plan.</x-ui.empty>
                @else
                    <span class="text-sm text-ink-3">¿Para qué mascota?</span>
                    <input type="hidden" name="mascota_id" value="{{ $mascotaId }}">
                    <div class="flex flex-wrap gap-2">
                        @foreach ($mascotas as $m)
                            <button type="button" wire:click="$set('mascotaId', {{ $m->id }})" @class(['cursor-pointer whitespace-nowrap rounded-[9px] border-[1.5px] bg-white px-4 py-[9px] text-sm', 'border-brand-500' => $mascotaId === $m->id, 'border-line-2' => $mascotaId !== $m->id])>{{ $m->nombre }}</button>
                        @endforeach
                    </div>
                    @error('mascota_id') <x-ui.alert>{{ $message }}</x-ui.alert> @enderror
                    @error('pago') <x-ui.alert>{{ $message }}</x-ui.alert> @enderror
                    {{-- Los datos de tarjeta no se envían al servidor (sin name). TODO: tokenizar con el SDK de Niubiz/Izipay y enviar solo el token. --}}
                    <div class="grid grid-cols-[repeat(auto-fit,minmax(180px,1fr))] gap-3">
                        <x-ui.input label="Número de tarjeta" placeholder="4111 1111 1111 1111" inputmode="numeric" autocomplete="cc-number" class="font-mono" />
                        <x-ui.input label="Vencimiento" placeholder="MM/AA" autocomplete="cc-exp" />
                        <x-ui.input label="CVV" placeholder="123" inputmode="numeric" autocomplete="cc-csc" />
                    </div>
                    <input type="hidden" name="token" value="">
                    <span class="text-[13px] leading-normal text-muted">El cobro se renueva cada mes el mismo día. Recibirás tu boleta electrónica por correo.</span>
                    <x-ui.button type="submit" class="self-start">Pagar @soles($plan->precio) y activar</x-ui.button>
                @endif
            </form>
        @endif
    @endif
</div>
