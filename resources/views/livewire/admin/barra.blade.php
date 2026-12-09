<?php

use App\Enums\EstadoCita;
use App\Enums\EstadoSunat;
use App\Enums\NivelTriaje;
use App\Models\Cita;
use App\Models\Comprobante;
use App\Models\Conversacion;
use App\Models\Emergencia;
use App\Models\Factura;
use App\Models\Mascota;
use App\Models\OrdenLaboratorio;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\User;
use App\Support\Auditoria;
use App\Support\SucursalActiva;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Barra superior del panel: avisos, buscador global y «+ Nueva cita».
 */
new class extends Component {
    public bool $avisosAbiertos = false;

    public string $buscar = '';

    public bool $modal = false;

    public ?int $mascotaId = null;

    public string $hora = '16:30';

    public ?int $veterinarioId = null;

    public string $motivo = 'Consulta general';

    public function marcarLeidos(): void
    {
        auth()->user()->forceFill(['avisos_leidos_at' => now()])->save();
    }

    public function abrirAviso(string $modulo): void
    {
        $this->marcarLeidos();
        $this->redirectRoute('admin.'.$modulo, navigate: true);
    }

    public function abrirModal(): void
    {
        abort_unless(auth()->user()->can('ver-agenda'), 403);
        $this->resetValidation();
        $this->veterinarioId ??= $this->veterinarios()->first()?->id;
        $this->modal = true;
    }

    public function agendar(): void
    {
        abort_unless(auth()->user()->can('ver-agenda'), 403);
        $this->validate([
            'mascotaId' => ['required', 'exists:mascotas,id'],
            'hora' => ['required', 'date_format:H:i'],
            'veterinarioId' => ['required', Rule::in($this->veterinarios()->pluck('id')->all())],
            'motivo' => ['required', 'string', 'max:150'],
        ], [], ['mascotaId' => 'mascota', 'veterinarioId' => 'veterinario']);

        $servicio = Servicio::where('nombre', $this->motivo)->first() ?? Servicio::where('nombre', 'Consulta general')->firstOrFail();
        $cita = Cita::create([
            'mascota_id' => $this->mascotaId,
            'servicio_id' => $servicio->id,
            'sucursal_id' => SucursalActiva::id(),
            'veterinario_id' => $this->veterinarioId,
            'inicio' => Carbon::parse(today()->toDateString().' '.$this->hora),
            'duracion_min' => $servicio->duracion_min,
            'estado' => EstadoCita::Programada,
            'canal' => 'recepcion',
            'motivo' => $this->motivo,
        ]);
        Auditoria::registrar('Agenda', 'Agendó la cita de '.$cita->mascota->nombre.' a las '.$this->hora, $cita);

        $this->reset('modal', 'mascotaId', 'motivo');
        $this->redirectRoute('admin.agenda', navigate: true);
    }

    /** @return Collection<int, User> */
    private function veterinarios(): Collection
    {
        return User::whereNotNull('cmvp')->orderBy('name')->get(['id', 'name']);
    }

    /**
     * Avisos en vivo de los módulos que el usuario puede ver.
     *
     * @return list<array{modulo: string, titulo: string, detalle: string, hora: Carbon, color: string}>
     */
    private function avisos(User $u): array
    {
        $avisos = [];

        if ($u->can('ver-emergencias')) {
            foreach (Emergencia::with('mascota')->whereNull('atendida_at')->where('nivel', NivelTriaje::Rojo)->get() as $e) {
                $avisos[] = ['modulo' => 'emergencias', 'titulo' => 'Emergencia en rojo', 'detalle' => $e->mascota->nombre.' · '.mb_strtolower($e->motivo).' · llegó '.$e->llegada_at->format('H:i'), 'hora' => $e->llegada_at, 'color' => 'oklch(0.55 0.17 25)'];
            }
        }
        if ($u->can('ver-mensajes')) {
            foreach (Conversacion::with(['user', 'mensajes' => fn ($q) => $q->where('desde_cliente', true)->latest()->limit(1)])->where('no_leidos_clinica', '>', 0)->get() as $c) {
                $avisos[] = ['modulo' => 'mensajes', 'titulo' => 'Nuevo mensaje de '.$c->user->name, 'detalle' => '"'.str($c->mensajes->first()->cuerpo ?? '')->limit(40).'"', 'hora' => $c->ultimo_mensaje_at ?? $c->updated_at, 'color' => 'oklch(0.48 0.09 175)'];
            }
        }
        if ($u->can('ver-laboratorio')) {
            foreach (OrdenLaboratorio::with('mascota')->where('estado', 'listo')->whereNull('adjuntado_at')->get() as $o) {
                $avisos[] = ['modulo' => 'laboratorio', 'titulo' => 'Resultados listos', 'detalle' => $o->examen.' de '.$o->mascota->nombre.' · '.$o->codigo, 'hora' => $o->updated_at, 'color' => 'oklch(0.55 0.09 240)'];
            }
        }
        if ($u->can('ver-inventario')) {
            foreach (Producto::whereColumn('stock', '<', 'stock_minimo')->get() as $p) {
                $avisos[] = ['modulo' => 'inventario', 'titulo' => $p->nombre.' bajo mínimo', 'detalle' => 'Quedan '.$p->stock.' unidades', 'hora' => $p->updated_at, 'color' => 'oklch(0.65 0.12 70)'];
            }
        }
        if ($u->can('ver-sunat')) {
            $pend = Comprobante::where('estado_sunat', EstadoSunat::Pendiente)->orderBy('created_at')->get(['id', 'created_at']);
            if ($pend->isNotEmpty()) {
                $avisos[] = ['modulo' => 'sunat', 'titulo' => 'Comprobantes pendientes', 'detalle' => $pend->count().' sin enviar a SUNAT', 'hora' => $pend->first()->created_at, 'color' => 'oklch(0.65 0.12 70)'];
            }
        }

        usort($avisos, fn ($a, $b) => $b['hora'] <=> $a['hora']);

        return $avisos;
    }

    /**
     * @return list<array{grupo: string, titulo: string, detalle: string, url: string}>
     */
    private function resultados(User $u): array
    {
        $q = trim($this->buscar);
        if (mb_strlen($q) < 2) {
            return [];
        }
        $like = '%'.$q.'%';
        $r = [];

        if ($u->can('ver-pacientes')) {
            foreach (Mascota::with('user:id,name')->where(fn ($w) => $w->where('nombre', 'like', $like)->orWhere('codigo', 'like', $like)->orWhere('microchip', 'like', $like))->limit(5)->get() as $m) {
                $r[] = ['grupo' => 'Pacientes', 'titulo' => $m->nombre, 'detalle' => $m->especie.' · '.$m->codigo.' · '.$m->user->name, 'url' => route('admin.pacientes.show', $m)];
            }
        }
        if ($u->can('ver-clientes')) {
            foreach (User::whereDoesntHave('roles')->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('document', 'like', $like)->orWhere('phone', 'like', $like))->limit(5)->get() as $c) {
                $r[] = ['grupo' => 'Clientes', 'titulo' => $c->name, 'detalle' => ($c->document ? 'DNI '.$c->document.' · ' : '').($c->phone ?? $c->email), 'url' => route('admin.clientes', ['q' => $c->name])];
            }
        }
        if ($u->can('ver-facturacion')) {
            foreach (Factura::with('mascota')->where('codigo', 'like', $like)->orWhereHas('mascota', fn ($m) => $m->where('nombre', 'like', $like))->latest('id')->limit(5)->get() as $f) {
                $r[] = ['grupo' => 'Facturas', 'titulo' => $f->codigo, 'detalle' => ($f->mascota->nombre ?? '').' · '.$f->estado()[0], 'url' => route('admin.facturacion', ['f' => $f->id])];
            }
        }

        return $r;
    }

    public function with(): array
    {
        $u = auth()->user();
        $avisos = $this->avisos($u);
        $leidos = $u->avisos_leidos_at;

        return [
            'avisos' => $avisos,
            'leidos' => $leidos,
            'noLeidos' => count(array_filter($avisos, fn ($a) => $leidos === null || $a['hora']->gt($leidos))),
            'resultados' => $this->resultados($u),
            'puedeAgendar' => $u->can('ver-agenda'),
            'mascotas' => $this->modal ? Mascota::with('user:id,name')->orderBy('nombre')->get(['id', 'nombre', 'user_id']) : collect(),
            'veterinarios' => $this->modal ? $this->veterinarios() : collect(),
            'servicios' => $this->modal ? Servicio::where('es_teleconsulta', false)->orderBy('nombre')->pluck('nombre') : collect(),
        ];
    }
};
?>

<div class="flex flex-wrap items-center gap-2.5" wire:poll.60s>
    {{-- Avisos --}}
    <div class="relative" x-data x-on:keydown.escape.window="$wire.set('avisosAbiertos', false)">
        <button type="button" wire:click="$toggle('avisosAbiertos')" class="relative whitespace-nowrap rounded-lg border border-line-2 bg-white px-3 py-[9px] text-sm" aria-haspopup="true" :aria-expanded="$wire.avisosAbiertos">
            Avisos
            @if ($noLeidos)
                <span class="absolute -right-1.5 -top-1.5 grid h-[18px] min-w-[18px] place-items-center rounded-[9px] bg-bad-500 px-[5px] text-[11px] font-semibold text-white">{{ $noLeidos }}</span>
            @endif
        </button>
        @if ($avisosAbiertos)
            <div class="fixed inset-0 z-10" wire:click="$set('avisosAbiertos', false)"></div>
            <div class="fixed right-6 top-[72px] z-20 w-[360px] max-w-[calc(100vw-48px)] overflow-hidden rounded-xl border border-line bg-white shadow-[0_12px_32px_rgba(31,29,26,.12)]">
                <div class="flex items-center justify-between border-b border-line-soft px-4 py-3">
                    <span class="text-sm font-semibold">Avisos</span>
                    <button type="button" wire:click="marcarLeidos" class="text-[13px] text-brand-600">Marcar todo como leído</button>
                </div>
                <div class="max-h-[60vh] overflow-auto">
                    @forelse ($avisos as $a)
                        @php $nuevo = $leidos === null || $a['hora']->gt($leidos); @endphp
                        <button type="button" wire:click="abrirAviso('{{ $a['modulo'] }}')" @class(['flex w-full gap-2.5 border-b border-line-soft px-4 py-3 text-left hover:bg-paper-2', 'bg-brand-50' => $nuevo, 'bg-white' => ! $nuevo])>
                            <span class="mt-1.5 size-2 flex-none rounded-full" style="background: {{ $a['color'] }}"></span>
                            <span class="flex min-w-0 flex-1 flex-col gap-0.5"><span class="text-sm font-medium">{{ $a['titulo'] }}</span><span class="text-[13px] text-muted">{{ $a['detalle'] }}</span></span>
                            <span class="whitespace-nowrap text-[11px] text-faint">{{ $a['hora']->isToday() ? $a['hora']->format('H:i') : $a['hora']->format('d/m') }}</span>
                        </button>
                    @empty
                        <p class="px-4 py-6 text-center text-sm text-muted">No hay avisos pendientes.</p>
                    @endforelse
                </div>
            </div>
        @endif
    </div>

    {{-- Buscador global --}}
    <div class="relative">
        <input type="search" wire:model.live.debounce.300ms="buscar" placeholder="Buscar mascota, cliente o factura…" aria-label="Buscar mascota, cliente o factura"
               class="w-[280px] max-w-[40vw] rounded-lg border border-line-2 bg-white px-3 py-[9px] text-sm outline-none focus:border-brand-500">
        @if (mb_strlen(trim($buscar)) >= 2)
            <div class="absolute right-0 top-[calc(100%+6px)] z-20 w-[340px] max-w-[calc(100vw-32px)] overflow-hidden rounded-xl border border-line bg-white shadow-[0_12px_32px_rgba(31,29,26,.12)]">
                @forelse (collect($resultados)->groupBy('grupo') as $grupo => $items)
                    <span class="block bg-paper-2 px-4 py-1.5 text-[11px] uppercase tracking-[.08em] text-muted">{{ $grupo }}</span>
                    @foreach ($items as $r)
                        <a href="{{ $r['url'] }}" wire:navigate class="flex flex-col border-b border-line-soft px-4 py-2.5 text-ink no-underline hover:bg-paper-2 hover:no-underline">
                            <span class="text-sm font-medium">{{ $r['titulo'] }}</span><span class="text-xs text-muted">{{ $r['detalle'] }}</span>
                        </a>
                    @endforeach
                @empty
                    <p class="px-4 py-5 text-center text-sm text-muted">Sin resultados para la búsqueda.</p>
                @endforelse
            </div>
        @endif
    </div>

    @if ($puedeAgendar)
        <x-ui.button wire:click="abrirModal">+ Nueva cita</x-ui.button>
    @endif

    {{-- Modal «Nueva cita» --}}
    @if ($modal)
        <div class="fixed inset-0 z-50 grid place-items-center bg-ink/40 p-5" wire:click.self="$set('modal', false)">
            <form wire:submit="agendar" class="flex w-[min(440px,100%)] flex-col gap-3.5 rounded-[14px] bg-white p-6" role="dialog" aria-modal="true" aria-labelledby="nueva-cita">
                <h2 id="nueva-cita" class="text-lg font-semibold">Nueva cita</h2>
                <x-ui.select label="Mascota" name="mascotaId" wire:model="mascotaId">
                    <option value="">Elige una mascota…</option>
                    @foreach ($mascotas as $m) <option value="{{ $m->id }}">{{ $m->nombre }} · {{ $m->user->name }}</option> @endforeach
                </x-ui.select>
                <div class="grid grid-cols-2 gap-3">
                    <x-ui.input label="Hora" name="hora" type="time" wire:model="hora" />
                    <x-ui.select label="Veterinario" name="veterinarioId" wire:model="veterinarioId">
                        @foreach ($veterinarios as $v) <option value="{{ $v->id }}">{{ $v->name }}</option> @endforeach
                    </x-ui.select>
                </div>
                <x-ui.input label="Motivo" name="motivo" wire:model="motivo" list="servicios-cita" />
                <datalist id="servicios-cita">@foreach ($servicios as $s) <option value="{{ $s }}"></option> @endforeach</datalist>
                <div class="flex justify-end gap-2 pt-1.5">
                    <x-ui.button type="button" variant="secondary" wire:click="$set('modal', false)">Cancelar</x-ui.button>
                    <x-ui.button type="submit">Agendar</x-ui.button>
                </div>
            </form>
        </div>
    @endif
</div>
