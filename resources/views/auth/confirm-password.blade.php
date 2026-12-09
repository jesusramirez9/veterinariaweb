<x-layouts::portal title="Confirmar contraseña">
    <x-auth.card title="Confirma tu contraseña" subtitle="Esta es una zona segura. Confirma tu contraseña para continuar." route="POST /user/confirm-password">
        <form method="POST" action="{{ route('password.confirm') }}" class="flex flex-col gap-3.5">
            @csrf
            <x-ui.input label="Contraseña" name="password" type="password" placeholder="••••••••" required autofocus autocomplete="current-password" />
            <x-ui.button type="submit" size="lg">Confirmar</x-ui.button>
        </form>
        @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::passkeys()) && auth()->user()->hasPasskeysEnabled())
            <div x-data="passkeyConfirm" x-show="supported" x-cloak class="flex flex-col gap-2.5">
                <x-ui.button variant="secondary" size="lg" x-on:click="verify" x-bind:disabled="loading" class="font-semibold">
                    <span x-text="loading ? 'Esperando tu passkey…' : 'Confirmar con passkey'">Confirmar con passkey</span>
                </x-ui.button>
                <template x-if="error"><x-ui.alert><span x-text="error"></span></x-ui.alert></template>
            </div>
        @endif
        <a href="{{ url()->previous() }}" class="text-sm text-muted">Cancelar</a>
    </x-auth.card>
</x-layouts::portal>
