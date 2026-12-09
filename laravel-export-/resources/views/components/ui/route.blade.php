{{-- Etiqueta de ruta (solo en local, para desarrollo) --}}
@if (app()->isLocal())
    <span class="self-start whitespace-nowrap rounded-[5px] bg-line-soft px-[7px] py-0.5 font-mono text-[11px] text-muted">{{ $slot }}</span>
@endif
