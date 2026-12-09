@props(['title', 'subtitle' => null, 'route' => null, 'width' => 'max-w-[420px]'])
<section class="mx-auto my-4 flex w-full {{ $width }} flex-col gap-4 rounded-2xl border border-line bg-white p-8">
    <div class="flex flex-col gap-1.5">
        @if ($route) <x-ui.route>{{ $route }}</x-ui.route> @endif
        <h1 class="text-[26px] font-bold tracking-tight">{{ $title }}</h1>
        @if ($subtitle) <p class="text-sm leading-relaxed text-ink-3">{!! $subtitle !!}</p> @endif
    </div>
    @if (session('status'))
        <x-ui.alert tone="ok">{{ __(session('status')) }}</x-ui.alert>
    @endif
    {{ $slot }}
</section>
