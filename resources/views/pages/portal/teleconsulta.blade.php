<?php

use App\Contracts\VideoLlamada;
use App\Enums\EstadoCita;
use App\Models\Cita;
use App\Models\Factura;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts::portal')] #[Title('Teleconsulta')] class extends Component {
    use WithFileUploads;

    /** @var array<int, UploadedFile> */
    public array $archivos = [];

    #[Locked]
    public int $citaId;

    public ?string $sala = null;

    public function mount(Cita $cita): void
    {
        $cita->loadMissing('mascota', 'servicio');
        abort_unless($cita->mascota->user_id === auth()->id() && $cita->servicio->es_teleconsulta, 404);
        abort_if(in_array($cita->estado, [EstadoCita::Pendiente, EstadoCita::Cancelada], true), 403, 'La teleconsulta aún no está confirmada.');
        $this->citaId = $cita->id;
    }

    private function cita(): Cita
    {
        return Cita::with('mascota', 'servicio', 'veterinario')->findOrFail($this->citaId);
    }

    public function unirme(VideoLlamada $video): void
    {
        $cita = $this->cita();
        abort_if($cita->estado === EstadoCita::Atendida, 403);
        $this->sala = $video->sala($cita);
        if ($cita->estado !== EstadoCita::EnConsulta) {
            $cita->update(['estado' => EstadoCita::EnConsulta]);
        }
    }

    /**
     * Fotos o videos del problema: quedan en la ficha del paciente para la veterinaria.
     */
    public function updatedArchivos(): void
    {
        $this->resetErrorBag();
        try {
            $this->validate([
                'archivos' => ['array', 'max:6'],
                'archivos.*' => ['file', 'mimetypes:image/jpeg,image/png,image/webp,image/heic,image/heif,video/mp4,video/quicktime,video/webm', 'max:20480'],
            ], ['archivos.*.mimetypes' => 'Solo se aceptan fotos (JPG, PNG, WEBP, HEIC) o videos (MP4, MOV, WEBM).', 'archivos.*.max' => 'Cada archivo puede pesar hasta 20 MB.']);
        } catch (ValidationException $e) {
            $this->archivos = [];

            throw $e;
        }

        $cita = $this->cita();
        foreach ($this->archivos as $a) {
            $cita->mascota->adjuntos()->create([
                'cita_id' => $cita->id,
                'tipo' => str_starts_with((string) $a->getMimeType(), 'video/') ? 'video' : 'foto',
                'nombre' => $a->getClientOriginalName(),
                'path' => $a->store('adjuntos/'.$cita->mascota_id, 'local'),
                'mime' => (string) $a->getMimeType(),
                'bytes' => (int) $a->getSize(),
                'user_id' => auth()->id(),
            ]);
        }
        $this->archivos = [];
    }

    public function salir(): void
    {
        DB::transaction(function () {
            $cita = Cita::with('mascota')->lockForUpdate()->findOrFail($this->citaId);
            if ($cita->estado === EstadoCita::Atendida) {
                return;
            }
            $cita->update(['estado' => EstadoCita::Atendida]);

            // Costo de la teleconsulta: queda como pago pendiente en Mi cuenta → Pagos
            $costo = (float) config('clinica.teleconsulta_costo');
            $sub = round($costo / (1 + config('clinica.igv')), 2); // el precio publicado ya incluye IGV
            $f = Factura::create([
                'user_id' => $cita->mascota->user_id, 'mascota_id' => $cita->mascota_id,
                'emitida_en' => today(), 'vence_en' => today()->addDays(7),
                'subtotal' => $sub, 'igv' => $costo - $sub, 'total' => $costo,
            ]);
            $f->items()->create(['descripcion' => 'Teleconsulta', 'monto' => $sub]);
        });

        $this->redirectRoute('cuenta.pagos', navigate: true);
    }

    public function with(): array
    {
        $cita = $this->cita();

        return ['cita' => $cita, 'subidos' => $cita->mascota->adjuntos()->where('cita_id', $cita->id)->latest()->get()];
    }
};
?>

<div class="flex flex-col gap-5" x-data="{ mic: true, cam: true, desde: null, ahora: Date.now(), t: null }" x-init="t = setInterval(() => ahora = Date.now(), 1000)" x-on:livewire:navigating.window="clearInterval(t)">
    @php $enCurso = (bool) $sala; @endphp
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-col gap-0.5"><h1 class="text-2xl font-bold tracking-tight">Teleconsulta · {{ $cita->mascota->nombre }}</h1><span class="text-sm text-muted">{{ $cita->inicio->isoFormat('D MMM · HH:mm') }} · {{ $cita->veterinario?->name ?? 'Dra. Laura Méndez' }}</span></div>
        <span class="rounded-lg border border-line bg-white px-2.5 py-[5px] font-mono text-[13px]">
            @if ($enCurso)
                <span x-init="desde ??= Date.now()" x-text="'En curso · ' + new Date(Math.max(0, ahora - (desde ?? ahora))).toISOString().substring(14, 19)">En curso</span>
            @else
                Sala de espera
            @endif
        </span>
    </div>
    <div class="flex flex-wrap items-start gap-[18px]">
        <div class="flex min-w-0 flex-[999_1_520px] flex-col gap-3">
            <div class="relative grid aspect-[16/10] place-items-center overflow-hidden rounded-2xl bg-night">
                @if ($enCurso)
                    {{-- TODO: incrustar la sala real (Daily / Twilio Video) con la URL de App\Contracts\VideoLlamada --}}
                    <span class="p-5 text-center font-mono text-xs text-faint">video de {{ $cita->veterinario?->name ?? 'la veterinaria' }}<br><span class="text-[11px]">{{ $sala }}</span></span>
                @else
                    <span class="p-5 text-center font-mono text-xs text-faint">La {{ $cita->veterinario ? str($cita->veterinario->name)->before(' ').' '.str($cita->veterinario->name)->afterLast(' ') : 'Dra. Méndez' }} se unirá en breve. Revisa tu cámara y micrófono.</span>
                @endif
                <div class="striped-dark absolute bottom-3.5 right-3.5 grid aspect-[4/3] w-[26%] place-items-center rounded-[10px] border-2 border-[#3a3732] font-mono text-[10px] text-faint" x-text="cam ? 'tu cámara' : 'cámara apagada'">tu cámara</div>
            </div>
            <div class="flex flex-wrap justify-center gap-2">
                @if ($enCurso)
                    <x-ui.button variant="secondary" x-on:click="mic = ! mic" x-text="mic ? 'Silenciar' : 'Activar micrófono'">Silenciar</x-ui.button>
                    <x-ui.button variant="secondary" x-on:click="cam = ! cam" x-text="cam ? 'Apagar cámara' : 'Encender cámara'">Apagar cámara</x-ui.button>
                    <x-ui.button variant="secondary" x-on:click="$refs.archivos.click()">Compartir foto</x-ui.button>
                    <button type="button" wire:click="salir" wire:confirm="¿Terminar la teleconsulta?" class="cursor-pointer whitespace-nowrap rounded-[9px] bg-[oklch(0.55_0.15_25)] px-[18px] py-[11px] text-sm font-semibold text-white">Salir</button>
                @else
                    <x-ui.button size="lg" class="px-6" wire:click="unirme">Unirme a la consulta</x-ui.button>
                @endif
            </div>
        </div>
        <aside class="flex max-w-[360px] flex-[1_1_280px] flex-col gap-3.5 rounded-[14px] border border-line bg-white p-[18px]">
            <span class="text-[15px] font-semibold">Antes de empezar</span>
            <span class="text-sm leading-normal text-ink-3">Ten a {{ $cita->mascota->nombre }} cerca, en un lugar con buena luz. Si tienes fotos o videos del problema, súbelos aquí para que la veterinaria los revise.</span>
            <label x-data="{ sobre: false }" x-on:dragover.prevent="sobre = true" x-on:dragleave="sobre = false"
                   x-on:drop.prevent="sobre = false; $wire.uploadMultiple('archivos', $event.dataTransfer.files)"
                   :class="sobre ? 'border-brand-500 bg-brand-50' : 'border-[#cfcac0]'"
                   class="grid aspect-video cursor-pointer place-items-center rounded-[10px] border-[1.5px] border-dashed text-center text-[13px] text-muted">
                <span wire:loading.remove wire:target="archivos">Arrastra fotos o videos<br><span class="text-xs text-faint">o haz clic para elegirlos</span></span>
                <span wire:loading wire:target="archivos">Subiendo…</span>
                <input type="file" x-ref="archivos" wire:model="archivos" multiple accept="image/*,video/*" class="sr-only">
            </label>
            @error('archivos') <span class="text-xs text-bad-700">{{ $message }}</span> @enderror
            @error('archivos.*') <span class="text-xs text-bad-700">{{ $message }}</span> @enderror
            @if ($subidos->isNotEmpty())
                <div class="grid grid-cols-3 gap-2">
                    @foreach ($subidos as $a)
                        <a href="{{ route('adjuntos.show', $a) }}" target="_blank" class="grid aspect-square place-items-center overflow-hidden rounded-lg border border-line bg-line-soft text-[11px] text-muted" title="{{ $a->nombre }}">
                            @if ($a->esImagen()) <img src="{{ route('adjuntos.show', $a) }}" alt="{{ $a->nombre }}" class="size-full object-cover"> @else Video @endif
                        </a>
                    @endforeach
                </div>
            @endif
            <div class="flex flex-col gap-1 border-t border-line-soft pt-3 text-[13px] text-muted">
                <span>La receta y las indicaciones aparecerán en <strong class="text-ink">Mis mascotas</strong> al terminar.</span>
                <span>Costo: @soles(config('clinica.teleconsulta_costo')), se cobra al finalizar.</span>
            </div>
        </aside>
    </div>
</div>
