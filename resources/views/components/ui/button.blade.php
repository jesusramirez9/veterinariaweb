@props(['variant' => 'primary', 'size' => 'md', 'href' => null])
@php
    $base = 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-[9px] font-semibold transition-colors disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer';
    $sizes = ['sm' => 'px-3 py-1.5 text-[13px]', 'md' => 'px-4 py-[11px] text-sm', 'lg' => 'px-5 py-[13px] text-[15px]'];
    $variants = [
        'primary' => 'bg-brand-500 text-white hover:bg-brand-600',
        'secondary' => 'border border-line-2 bg-white text-ink font-normal hover:bg-paper-2',
        'dark' => 'bg-ink text-white hover:bg-night-3',
        'danger' => 'bg-bad-50 text-bad-700 hover:brightness-95',
        'ghost' => 'bg-transparent text-ink hover:bg-sand font-medium',
    ];
    $class = $base.' '.$sizes[$size].' '.$variants[$variant];
@endphp
@if ($href)
    <a href="{{ $href }}" wire:navigate {{ $attributes->class($class.' no-underline hover:no-underline') }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($class) }}>{{ $slot }}</button>
@endif
