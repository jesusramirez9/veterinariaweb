@props(['on' => false])
<button type="button" {{ $attributes->class(['flex h-[22px] w-[38px] flex-none rounded-full p-0.5 transition-colors', 'justify-end bg-brand-500' => $on, 'justify-start bg-[#d9d5cc]' => ! $on]) }}>
    <span class="size-[18px] rounded-full bg-white"></span>
</button>
