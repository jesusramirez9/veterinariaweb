@props(['padding' => true])
<section {{ $attributes->class(['rounded-[14px] border border-line bg-white', 'flex flex-col gap-3.5 p-[22px]' => $padding, 'overflow-hidden' => ! $padding]) }}>{{ $slot }}</section>
