@props(['label' => null, 'name' => null, 'hint' => null])
@php $error = $name ? $errors->first($name) : null; @endphp
<label class="flex flex-col gap-1.5 text-[13px] text-ink-3">
    @if ($label) <span>{{ $label }}</span> @endif
    <input name="{{ $name }}" {{ $attributes->class([
        'rounded-[9px] border bg-white px-3 py-[11px] text-[15px] text-ink outline-none focus:border-brand-500 focus:ring-2 focus:ring-brand-50',
        'border-bad-500' => $error,
        'border-line-2' => ! $error,
    ]) }}>
    @if ($error) <span class="text-xs text-bad-700">{{ $error }}</span>
    @elseif ($hint) <span class="text-xs text-faint">{{ $hint }}</span> @endif
</label>
