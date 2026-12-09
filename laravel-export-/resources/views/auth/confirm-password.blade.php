<x-layouts::portal>
    <x-auth.card title="Confirma tu contraseña" subtitle="Esta es una zona segura. Confirma tu contraseña para continuar." route="POST /user/confirm-password">
        <form method="POST" action="{{ route('password.confirm') }}" class="flex flex-col gap-3.5">
            @csrf
            <x-ui.input label="Contraseña" name="password" type="password" placeholder="••••••••" required autofocus autocomplete="current-password" />
            <x-ui.button type="submit" size="lg">Confirmar</x-ui.button>
        </form>
        <a href="{{ url()->previous() }}" class="text-sm text-muted">Cancelar</a>
    </x-auth.card>
</x-layouts::portal>
