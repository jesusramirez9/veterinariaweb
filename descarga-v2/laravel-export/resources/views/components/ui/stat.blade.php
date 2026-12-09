@props(['label', 'value', 'note' => null])
<div class="flex flex-col gap-1.5 rounded-xl border border-line bg-white px-[18px] py-4">
    <span class="text-[13px] text-muted">{{ $label }}</span>
    <span class="text-[28px] font-semibold tracking-tight">{{ $value }}</span>
    @if ($note) <span class="text-xs text-muted">{{ $note }}</span> @endif
</div>
