<x-layouts::portal title="Restablecer contraseña">
    <x-auth.card title="Crea una nueva contraseña" route="POST /reset-password">
        <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-3.5">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <x-ui.input label="Correo electrónico" name="email" type="email" :value="old('email', $request->email)" required />
            <x-ui.input label="Nueva contraseña" name="password" type="password" placeholder="Mínimo 8 caracteres" required autocomplete="new-password" />
            <x-ui.input label="Confirmar contraseña" name="password_confirmation" type="password" required autocomplete="new-password" />
            <x-ui.button type="submit" size="lg">Restablecer contraseña</x-ui.button>
        </form>
    </x-auth.card>
</x-layouts::portal>
