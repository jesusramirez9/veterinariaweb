@props(['tone' => 'bad'])
@php $t = ['bad' => 'bg-bad-50 text-bad-700', 'ok' => 'bg-ok-50 text-ok-700', 'warn' => 'bg-warn-50 text-warn-700']; @endphp
<div {{ $attributes->class('rounded-[9px] px-3 py-2.5 text-sm leading-snug '.$t[$tone]) }}>{{ $slot }}</div>
