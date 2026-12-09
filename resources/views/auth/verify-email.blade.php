<x-layouts::portal title="Verifica tu correo">
    <x-auth.card title="Verifica tu correo" subtitle="Te enviamos un enlace de verificación a <strong>{{ auth()->user()->email }}</strong>. Ábrelo para activar tu cuenta. Si no lo encuentras, revisa la carpeta de spam." route="POST /email/verification-notification" width="max-w-[480px]">
        @if (session('status') === 'verification-link-sent')
            <x-ui.alert tone="ok">Se ha enviado un nuevo enlace de verificación a tu correo.</x-ui.alert>
        @endif
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <form method="POST" action="{{ route('verification.send') }}">@csrf<x-ui.button type="submit">Reenviar correo de verificación</x-ui.button></form>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-sm text-muted">Cerrar sesión</button></form>
        </div>
    </x-auth.card>
</x-layouts::portal>
