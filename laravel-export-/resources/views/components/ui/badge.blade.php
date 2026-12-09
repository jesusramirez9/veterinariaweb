@props(['tone' => 'mute'])
@php
    $tones = [
        'ok' => 'bg-ok-50 text-ok-700', 'info' => 'bg-info-50 text-info-700', 'warn' => 'bg-warn-50 text-warn-700',
        'bad' => 'bg-bad-50 text-bad-700', 'mute' => 'bg-line-soft text-ink-3', 'brand' => 'bg-brand-50 text-brand-700',
    ];
@endphp
<span {{ $attributes->class('inline-flex items-center whitespace-nowrap rounded-full px-[9px] py-[3px] text-xs font-medium '.$tones[$tone]) }}>{{ $slot }}</span>
