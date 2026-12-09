@props(['name' => null])
<label class="flex items-start gap-2.5 text-sm leading-snug text-ink-2">
    <input type="checkbox" name="{{ $name }}" {{ $attributes->class('mt-0.5 size-[18px] accent-brand-500') }}>
    <span>{{ $slot }}</span>
</label>
@error($name) <span class="-mt-2 text-xs text-bad-700">{{ $message }}</span> @enderror
