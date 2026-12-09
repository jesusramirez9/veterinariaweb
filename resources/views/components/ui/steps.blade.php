@props(['total', 'current'])
<div class="grid gap-1.5" style="grid-template-columns: repeat({{ $total }}, minmax(0, 1fr))">
    @for ($i = 0; $i < $total; $i++)
        <span @class(['h-1 rounded-sm', 'bg-brand-500' => $i <= $current, 'bg-line' => $i > $current])></span>
    @endfor
</div>
