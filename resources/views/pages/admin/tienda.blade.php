<?php

use App\Actions\Ventas\RegistrarCobro;
use App\Enums\MetodoPago;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\SucursalActiva;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Tienda')] class extends Component {
    /** @var array<int, int> producto_id => cantidad */
    public array $venta = [];

    public string $metodo = 'Efectivo';

    public string $dni = '';

    public ?string $mensaje = null;

    public function avanzar(int $id): void
    {
        $p = Pedido::findOrFail($id);
        $p->update(['estado' => $p->estado->siguiente()]);
        // TODO: notificar al cliente por WhatsApp cuando pase a "despachado" (App\Contracts\WhatsApp)
    }

    public function agregar(int $id): void
    {
        $p = Producto::where('en_tienda', true)->findOrFail($id);
        $actual = $this->venta[$id] ?? 0;
        if ($actual < $p->stock) {
            $this->venta[$id] = $actual + 1;
        }
        $this->mensaje = null;
    }

    public function quitar(int $id): void
    {
        if (($this->venta[$id] ?? 0) <= 1) {
            unset($this->venta[$id]);
        } else {
            $this->venta[$id]--;
        }
    }

    public function cobrar(RegistrarCobro $cobrar): void
    {
        $this->validate([
            'venta' => ['required', 'array', 'min:1'],
            'metodo' => ['required', Rule::in(MetodoPago::valores())],
            'dni' => ['nullable', 'digits:8'],
        ], ['venta.required' => 'Agrega al menos un producto.'], ['metodo' => 'método de pago', 'dni' => 'DNI']);

        $c = DB::transaction(function () use ($cobrar) {
            $productos = Producto::whereIn('id', array_keys($this->venta))->lockForUpdate()->get()->keyBy('id');
            $items = [];
            foreach ($this->venta as $id => $cant) {
                $p = $productos[$id] ?? null;
                if (! $p || $p->stock < $cant) {
                    throw ValidationException::withMessages(['venta' => 'Stock insuficiente de '.($p->nombre ?? 'un producto').'.']);
                }
                $items[] = [$p->nombre, (int) $cant, (float) $p->precio];
            }

            $c = $cobrar(
                metodo: $this->metodo,
                clienteNombre: 'Venta mostrador',
                documento: $this->dni !== '' ? $this->dni : '00000000',
                concepto: 'venta tienda',
                items: $items,
                sucursalCaja: SucursalActiva::id(),
            );

            foreach ($this->venta as $id => $cant) {
                $productos[$id]->ajustarStock(-$cant, 'Venta en mostrador', $c->folio());
            }

            return $c;
        });

        $this->mensaje = 'Boleta '.$c->folio().' emitida · S/ '.number_format((float) $c->total, 2).' con '.$this->metodo;
        $this->reset('venta', 'dni');
    }

    public function with(): array
    {
        $productos = Producto::where('activo', true)->where('en_tienda', true)->orderBy('categoria')->orderBy('nombre')->get();
        $lineas = collect($this->venta)->map(fn ($q, $id) => ($p = $productos->firstWhere('id', $id)) ? (object) ['id' => $id, 'nombre' => $p->nombre, 'cantidad' => $q, 'total' => $q * (float) $p->precio] : null)->filter();

        return [
            'pedidos' => Pedido::with('items')->latest()->limit(30)->get(),
            'productos' => $productos,
            'lineas' => $lineas,
            'total' => $lineas->sum('total'),
            'metodos' => MetodoPago::valores(),
        ];
    }
};
?>

<div class="flex flex-col gap-6">
    <x-ui.card :padding="false" class="rounded-xl" wire:poll.30s.keep-alive="$refresh">
        <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-line px-[18px] py-3.5"><span class="text-[15px] font-semibold">Pedidos del portal web</span><span class="text-[13px] text-muted">Se actualiza al recibir pedidos del Portal Cliente</span></div>
        <div class="overflow-x-auto">
            @forelse ($pedidos as $o)
                @php $tone = ['warn', 'info', 'info', 'ok'][$o->estado->paso()]; @endphp
                <div class="grid min-w-[560px] grid-cols-[90px_minmax(0,1fr)_110px_auto] items-center gap-3 border-b border-line-soft px-[18px] py-3 text-sm" wire:key="o-{{ $o->id }}">
                    <span class="font-mono text-xs">{{ $o->codigo }}</span>
                    <span class="flex min-w-0 flex-col"><span class="font-medium">{{ $o->cliente_nombre }} · {{ $o->entrega === 'delivery' ? 'Delivery' : 'Recojo en tienda' }}</span><span class="text-[13px] text-muted">{{ $o->items->map(fn ($i) => $i->cantidad.' × '.$i->nombre)->implode(', ') }} · {{ $o->metodo_pago }}</span></span>
                    <span class="font-mono text-[13px]">@soles($o->total)</span>
                    <button wire:click="avanzar({{ $o->id }})"><x-ui.badge :tone="$tone">{{ $o->estado->label($o->entrega === 'delivery') }}</x-ui.badge></button>
                </div>
            @empty
                <div class="p-[22px] text-center text-sm text-muted">Aún no hay pedidos web. Haz una compra en el Portal Cliente para verla aquí.</div>
            @endforelse
        </div>
    </x-ui.card>

    <div class="flex flex-wrap items-start gap-[18px]">
        <div class="grid min-w-0 flex-[999_1_420px] grid-cols-[repeat(auto-fill,minmax(170px,1fr))] gap-3">
            @foreach ($productos as $p)
                <button wire:click="agregar({{ $p->id }})" wire:key="p-{{ $p->id }}" @disabled($p->stock < 1) class="flex cursor-pointer flex-col gap-2 rounded-xl border border-line bg-white p-3 text-left hover:border-brand-300 disabled:cursor-not-allowed disabled:opacity-50">
                    <x-ui.placeholder label="producto" class="aspect-square rounded-lg" />
                    <span class="text-sm font-medium leading-tight">{{ $p->nombre }}</span>
                    <span class="flex justify-between text-[13px]"><span class="font-mono">@soles($p->precio)</span><span class="text-faint">{{ $p->stock }} u</span></span>
                </button>
            @endforeach
        </div>
        <section class="sticky top-5 flex max-w-[380px] flex-[1_1_280px] flex-col gap-3 rounded-xl border border-line bg-white p-[18px]">
            <h2 class="text-[15px] font-semibold">Venta actual</h2>
            @forelse ($lineas as $l)
                <div class="flex items-center justify-between gap-2.5 border-b border-line-soft py-1.5 text-sm" wire:key="l-{{ $l->id }}">
                    <span class="min-w-0 flex-1">{{ $l->nombre }}</span>
                    <span class="flex items-center gap-1.5">
                        <button wire:click="quitar({{ $l->id }})" class="size-6 cursor-pointer rounded-md border border-line-2 bg-white">−</button>
                        <span class="w-[18px] text-center font-mono text-[13px]">{{ $l->cantidad }}</span>
                        <button wire:click="agregar({{ $l->id }})" class="size-6 cursor-pointer rounded-md border border-line-2 bg-white">+</button>
                    </span>
                    <span class="w-[84px] text-right font-mono text-[13px]">@soles($l->total)</span>
                </div>
            @empty
                <span class="py-4 text-sm text-muted">Toca un producto para agregarlo.</span>
            @endforelse
            <div class="flex justify-between pt-1 text-[17px] font-semibold"><span>Total</span><span class="font-mono">@soles($total)</span></div>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($metodos as $m)
                    <button wire:click="$set('metodo', '{{ $m }}')" @class(['cursor-pointer rounded-[7px] border px-2.5 py-1.5 text-[13px]', 'border-ink bg-ink text-white' => $metodo === $m, 'border-line-2 bg-white' => $metodo !== $m])>{{ $m }}</button>
                @endforeach
            </div>
            <x-ui.input label="DNI del cliente (opcional)" name="dni" wire:model="dni" inputmode="numeric" maxlength="8" />
            @error('venta') <x-ui.alert>{{ $message }}</x-ui.alert> @enderror
            @error('caja') <x-ui.alert>{{ $message }} <a href="{{ route('admin.caja') }}" wire:navigate>Ir a Caja</a></x-ui.alert> @enderror
            <x-ui.button wire:click="cobrar" wire:loading.attr="disabled">Cobrar y emitir boleta</x-ui.button>
            @if ($mensaje) <span class="text-[13px] text-ok-700">{{ $mensaje }}</span> @endif
        </section>
    </div>
</div>
