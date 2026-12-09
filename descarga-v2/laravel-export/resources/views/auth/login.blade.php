<x-layouts::portal>
    <x-auth.card title="Ingresar" subtitle="Accede a tus citas, mascotas y pedidos." route="POST /login">
        @if ($errors->any()) <x-ui.alert>{{ $errors->first() }}</x-ui.alert> @endif
        <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-3.5">
            @csrf
            <x-ui.input label="Correo electrónico" name="email" type="email" :value="old('email')" placeholder="ana.torres@mail.com" required autofocus autocomplete="username" />
            <x-ui.input label="Contraseña" name="password" type="password" placeholder="••••••••" required autocomplete="current-password" />
            <div class="flex flex-wrap items-center justify-between gap-2.5 text-[13px]">
                <label class="flex items-center gap-2 text-ink-2"><input type="checkbox" name="remember" class="size-4 accent-brand-500">Recordarme</label>
                <a href="{{ route('password.request') }}" class="font-medium">¿Olvidaste tu contraseña?</a>
            </div>
            <x-ui.button type="submit" size="lg">Ingresar</x-ui.button>
        </form>
        <p class="text-center text-sm text-ink-3">¿Aún no tienes cuenta? <a href="{{ route('register') }}" class="font-semibold">Regístrate</a></p>
        <a href="{{ route('tienda') }}" class="text-center text-[13px] text-muted">Seguir como visitante</a>
    </x-auth.card>
</x-layouts::portal>
