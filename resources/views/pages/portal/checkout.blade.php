<?php

use App\Actions\Ventas\RegistrarCobro;
use App\Contracts\PasarelaPagos;
use App\Mail\PedidoConfirmado;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Support\Cart;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Finalizar compra')] class extends Component {
    public int $step = 0;
    public ?string $pedido = null;

    public string $nombre = '';
    public string $documento = '';
    public string $telefono = '';
    public string $email = '';

    public string $entrega = 'recojo';
    public ?int $sucursal_id = null;
    public string $direccion = '';

    public string $pago = 'Yape';
    public string $comprobante = 'boleta';
    public string $ruc = '';
    public string $razon_social = '';

    public function mount(): void
    {
        if (Cart::count() === 0) {
            $this->redirectRoute('tienda', navigate: true);

            return;
        }
        if ($u = auth()->user()) {
            [$this->nombre, $this->documento, $this->telefono, $this->email] = [$u->name, (string) $u->document, (string) $u->phone, $u->email];
        }
        $this->sucursal_id = Sucursal::value('id');
    }

    #[Computed]
    public function lines() { return Cart::lines(); }

    #[Computed]
    public function envio(): float { return $this->entrega === 'delivery' ? (float) config('clinica.envio_delivery') : 0; }

    /**
     * Precio unitario con el descuento del plan de salud, por producto.
     *
     * @return array<int, float>
     */
    #[Computed]
    public function precios(): array
    {
        $u = auth()->user();
        $precios = [];
        foreach ($this->lines as $l) {
            $pct = $u ? $u->descuentoTienda($l->producto->categoria)[0] : 0;
            $precios[$l->producto->id] = round((float) $l->producto->precio * (100 - $pct) / 100, 2);
        }

        return $precios;
    }

    #[Computed]
    public function descuento(): float
    {
        return round($this->lines->sum(fn ($l) => ((float) $l->producto->precio - $this->precios[$l->producto->id]) * $l->cantidad), 2);
    }

    #[Computed]
    public function planDescuento(): ?string
    {
        $u = auth()->user();
        if (! $u || $this->descuento <= 0) {
            return null;
        }

        return $this->lines->map(fn ($l) => $u->descuentoTienda($l->producto->categoria)[1])->filter()->first();
    }

    #[Computed]
    public function total(): float
    {
        return round($this->lines->sum('total') - $this->descuento + $this->envio, 2);
    }

    public function next(): void
    {
        match ($this->step) {
            0 => $this->validate([
                'nombre' => 'required|max:120', 'documento' => 'required|digits_between:8,12',
                'telefono' => 'required|max:20', 'email' => 'required|email',
            ]),
            1 => $this->validate([
                'entrega' => 'in:recojo,delivery',
                'sucursal_id' => 'required_if:entrega,recojo|nullable|exists:sucursales,id',
                'direccion' => 'required_if:entrega,delivery|max:255',
            ]),
            default => null,
        };
        $this->step === 2 ? $this->place() : $this->step++;
    }

    public function back(): void
    {
        $this->step === 0 ? $this->redirectRoute('tienda', navigate: true) : $this->step--;
    }

    private function place(): void
    {
        $this->validate([
            'pago' => 'in:Yape,Plin,Tarjeta,Pago en tienda',
            'comprobante' => 'in:boleta,factura',
            'ruc' => 'required_if:comprobante,factura|nullable|digits:11',
            'razon_social' => 'required_if:comprobante,factura|nullable|max:200',
        ]);

        $total = $this->total;

        // Cobro en línea (Pago en tienda se cobra en el mostrador al recoger).
        // TODO: el SDK de la pasarela tokeniza la tarjeta en el navegador; si el registro falla después del cobro, anular el cargo.
        $cobro = null;
        if ($this->pago !== 'Pago en tienda') {
            $cobro = app(PasarelaPagos::class)->cobrar($total, $this->pago, 'Pedido web');
            if (! $cobro->aprobado) {
                $this->addError('pago', $cobro->mensaje ?: 'El pago no fue aprobado. Intenta con otro método.');

                return;
            }
        }

        $pedido = DB::transaction(function () use ($cobro) {
            $productos = Producto::whereIn('id', $this->lines->map(fn ($l) => $l->producto->id))->lockForUpdate()->get()->keyBy('id');
            foreach ($this->lines as $l) {
                if ($productos[$l->producto->id]->stock < $l->cantidad) {
                    throw ValidationException::withMessages(['pago' => 'Ya no hay stock suficiente de '.$l->producto->nombre.'.']);
                }
            }

            $sub = $this->lines->sum('total');
            $p = Pedido::create([
                'user_id' => auth()->id(), 'cliente_nombre' => $this->nombre, 'cliente_documento' => $this->documento,
                'cliente_telefono' => $this->telefono, 'cliente_email' => $this->email, 'entrega' => $this->entrega,
                'sucursal_id' => $this->entrega === 'recojo' ? $this->sucursal_id : null, 'direccion' => $this->direccion ?: null,
                'metodo_pago' => $this->pago, 'comprobante_tipo' => $this->comprobante, 'ruc' => $this->ruc ?: null,
                'razon_social' => $this->razon_social ?: null, 'subtotal' => $sub, 'descuento' => $this->descuento, 'envio' => $this->envio, 'total' => $this->total,
            ]);
            foreach ($this->lines as $l) {
                $p->items()->create(['producto_id' => $l->producto->id, 'nombre' => $l->producto->nombre, 'precio' => $l->producto->precio, 'cantidad' => $l->cantidad]);
                $productos[$l->producto->id]->ajustarStock(-$l->cantidad, 'Venta web', $p->codigo);
            }

            if ($cobro) {
                $items = $this->lines->map(fn ($l) => [$l->producto->nombre, (int) $l->cantidad, $this->precios[$l->producto->id]])->values()->all();
                if ($this->envio > 0) {
                    $items[] = ['Envío a domicilio', 1, (float) $this->envio];
                }
                app(RegistrarCobro::class)(
                    metodo: $this->pago,
                    clienteNombre: $this->nombre,
                    documento: $this->documento,
                    concepto: 'Pedido '.$p->codigo,
                    items: $items,
                    relaciones: ['user_id' => auth()->id(), 'pedido_id' => $p->id],
                    referencia: $cobro->referencia,
                    ruc: $this->comprobante === 'factura' ? $this->ruc : null,
                    razonSocial: $this->comprobante === 'factura' ? $this->razon_social : null,
                );
            }

            return $p;
        });

        Mail::to($pedido->cliente_email)->send(new PedidoConfirmado($pedido->load('items', 'sucursal', 'comprobante')));
        Cart::clear();
        $this->dispatch('cart-updated');
        $this->pedido = $pedido->codigo;
    }
};
?>

<div>
@if ($pedido)
    <section class="mx-auto my-6 flex max-w-[560px] flex-col items-center gap-3.5 rounded-2xl border border-line bg-white p-9 text-center">
        <span class="grid size-[52px] place-items-center rounded-full bg-ok-50 text-2xl font-bold text-ok-700">✓</span>
        <h1 class="text-[26px] font-bold tracking-tight">¡Pedido confirmado!</h1>
        <p class="text-pretty text-[15px] leading-relaxed text-ink-3">
            {{ $entrega === 'delivery' ? 'Te avisaremos por WhatsApp cuando salga a reparto.' : 'Te avisaremos por WhatsApp cuando esté listo para recoger.' }}
            Enviamos tu {{ $comprobante }} electrónica al correo.
        </p>
        <span class="rounded-lg bg-[#f7f5f1] px-3.5 py-2 font-mono text-sm">{{ $pedido }}</span>
        <div class="flex flex-wrap justify-center gap-2.5 pt-1.5">
            @auth <x-ui.button :href="route('cuenta.pedidos')">Ver mis pedidos</x-ui.button>
            @else <x-ui.button :href="route('register')">Crear cuenta para seguir el pedido</x-ui.button> @endauth
            <x-ui.button variant="secondary" :href="route('inicio')">Volver al inicio</x-ui.button>
        </div>
    </section>
@else
<div class="flex flex-wrap items-start gap-6">
    <div class="flex min-w-0 flex-[999_1_480px] flex-col gap-[18px]">
        <h1 class="text-[28px] font-bold tracking-tight">Finalizar compra</h1>
        <div class="flex flex-wrap gap-2">
            @foreach (['Datos', 'Entrega', 'Pago'] as $i => $label)
                <span @class(['flex items-center gap-2 text-sm font-medium', 'text-ink' => $i <= $step, 'text-faint' => $i > $step])>
                    <span @class(['grid size-6 place-items-center rounded-full text-xs font-semibold',
                        'bg-brand-50 text-brand-700' => $i < $step, 'bg-brand-500 text-white' => $i === $step, 'bg-sand text-faint' => $i > $step])>{{ $i + 1 }}</span>
                    {{ $label }}<span class="h-px w-6 bg-[#d9d5cc]"></span>
                </span>
            @endforeach
        </div>
        <x-ui.card>
            @if ($step === 0)
                @guest
                    <div class="flex flex-wrap items-center justify-between gap-2.5 rounded-[10px] bg-[#f7f5f1] px-3.5 py-3 text-sm">
                        <span>¿Ya tienes cuenta? Ingresa para usar tus datos guardados.</span>
                        <x-ui.button variant="secondary" size="sm" :href="route('login')" class="border-ink font-semibold">Ingresar</x-ui.button>
                    </div>
                    <span class="text-base font-semibold">Comprar como invitado</span>
                @else
                    <span class="text-base font-semibold">Tus datos</span>
                @endguest
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.input label="Nombres y apellidos" name="nombre" wire:model="nombre" placeholder="Ej. Carlos Huamán" />
                    <x-ui.input label="DNI / CE" name="documento" wire:model="documento" placeholder="8 dígitos" />
                    <x-ui.input label="Celular" name="telefono" wire:model="telefono" placeholder="987 654 321" />
                    <x-ui.input label="Correo electrónico" name="email" type="email" wire:model="email" placeholder="tu@correo.com" />
                </div>
            @elseif ($step === 1)
                <span class="text-base font-semibold">¿Cómo quieres recibir tu pedido?</span>
                @foreach (['recojo' => ['Recojo en tienda', 'Listo en 2 horas en la sede que elijas.', 0], 'delivery' => ['Delivery', 'Lima Metropolitana, de 24 a 48 horas.', config('clinica.envio_delivery')]] as $id => [$t, $d, $precio])
                    <label @class(['flex cursor-pointer items-start gap-3 rounded-[10px] border-[1.5px] px-4 py-3.5', 'border-brand-500' => $entrega === $id, 'border-line' => $entrega !== $id])>
                        <input type="radio" wire:model.live="entrega" value="{{ $id }}" class="mt-1 accent-brand-500">
                        <span class="flex flex-1 flex-col gap-0.5"><span class="text-[15px] font-semibold">{{ $t }}</span><span class="text-sm text-ink-3">{{ $d }}</span></span>
                        <span class="font-mono text-sm">{{ $precio ? 'S/ '.number_format($precio, 2) : 'Gratis' }}</span>
                    </label>
                @endforeach
                @if ($entrega === 'recojo')
                    <x-ui.select label="Sede de recojo" name="sucursal_id" wire:model="sucursal_id">
                        @foreach (\App\Models\Sucursal::all() as $s) <option value="{{ $s->id }}">{{ $s->nombre }} · {{ $s->direccion }}</option> @endforeach
                    </x-ui.select>
                @else
                    <x-ui.input label="Dirección de entrega" name="direccion" wire:model="direccion" placeholder="Calle, número, distrito y referencia" />
                @endif
            @else
                <span class="text-base font-semibold">Método de pago</span>
                <div class="grid grid-cols-[repeat(auto-fit,minmax(130px,1fr))] gap-2.5">
                    @foreach (['Yape', 'Plin', 'Tarjeta', 'Pago en tienda'] as $m)
                        <button wire:click="$set('pago', '{{ $m }}')" @class(['rounded-[10px] border-[1.5px] bg-white px-2.5 py-3.5 text-sm font-semibold', 'border-brand-500' => $pago === $m, 'border-line' => $pago !== $m])>{{ $m }}</button>
                    @endforeach
                </div>
                <span class="pt-1.5 text-base font-semibold">Comprobante</span>
                <div class="flex flex-wrap gap-2.5">
                    @foreach (['boleta' => 'Boleta (DNI)', 'factura' => 'Factura (RUC)'] as $id => $l)
                        <button wire:click="$set('comprobante', '{{ $id }}')" @class(['rounded-[10px] border-[1.5px] bg-white px-4 py-2.5 text-sm', 'border-brand-500' => $comprobante === $id, 'border-line' => $comprobante !== $id])>{{ $l }}</button>
                    @endforeach
                </div>
                @if ($comprobante === 'factura')
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-ui.input label="RUC" name="ruc" wire:model="ruc" placeholder="11 dígitos" />
                        <x-ui.input label="Razón social" name="razon_social" wire:model="razon_social" placeholder="Empresa S.A.C." />
                    </div>
                @endif
            @endif
            <div class="flex justify-between gap-2.5 pt-1.5">
                <x-ui.button variant="secondary" wire:click="back">{{ $step === 0 ? '‹ Seguir comprando' : '‹ Atrás' }}</x-ui.button>
                <x-ui.button wire:click="next" wire:loading.attr="disabled">{{ $step === 2 ? 'Pagar S/ '.number_format($this->total, 2) : 'Continuar' }}</x-ui.button>
            </div>
        </x-ui.card>
    </div>
    <aside class="sticky top-28 flex max-w-[400px] flex-[1_1_300px] flex-col gap-3 rounded-[14px] border border-line bg-white p-5">
        <span class="text-base font-semibold">Resumen</span>
        @foreach ($this->lines as $l)
            <div class="flex justify-between gap-2.5 text-sm"><span>{{ $l->cantidad }} × {{ $l->producto->nombre }}</span><span class="whitespace-nowrap font-mono text-[13px]">@soles($l->total)</span></div>
        @endforeach
        <div class="flex flex-col gap-1.5 border-t border-line pt-2.5 text-sm">
            <div class="flex justify-between text-ink-3"><span>Subtotal</span><span class="font-mono">@soles($this->lines->sum('total'))</span></div>
            @if ($this->descuento > 0)
                <div class="flex justify-between text-ok-700"><span>Descuento {{ $this->planDescuento }}</span><span class="font-mono">− @soles($this->descuento)</span></div>
            @endif
            <div class="flex justify-between text-ink-3"><span>Envío</span><span class="font-mono">{{ $this->envio ? 'S/ '.number_format($this->envio, 2) : 'Gratis' }}</span></div>
            <div class="flex justify-between pt-1 text-lg font-semibold"><span>Total</span><span class="font-mono">@soles($this->total)</span></div>
            <span class="text-xs text-faint">Precios incluyen IGV.</span>
        </div>
    </aside>
</div>
@endif
</div>
