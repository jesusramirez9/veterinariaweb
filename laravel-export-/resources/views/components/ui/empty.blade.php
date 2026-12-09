@props(['title', 'action' => null, 'href' => null])
<div class="flex flex-col items-center gap-2 px-5 py-8 text-center">
    <span class="text-[15px] font-semibold">{{ $title }}</span>
    <span class="max-w-sm text-sm leading-relaxed text-muted">{{ $slot }}</span>
    @if ($action) <x-ui.button variant="secondary" :href="$href" class="mt-1.5">{{ $action }}</x-ui.button> @endif
</div>
