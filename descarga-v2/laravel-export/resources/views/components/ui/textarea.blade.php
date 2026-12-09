@props(['label' => null, 'name' => null, 'rows' => 3])
<label class="flex flex-col gap-1.5 text-[13px] text-ink-3">
    @if ($label) <span>{{ $label }}</span> @endif
    <textarea name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->class('resize-y rounded-[9px] border border-line-2 bg-white px-3 py-[11px] text-[15px] text-ink outline-none focus:border-brand-500') }}></textarea>
    @error($name) <span class="text-xs text-bad-700">{{ $message }}</span> @enderror
</label>
