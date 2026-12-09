<x-layouts::portal title="Recuperar contraseña">
    <x-auth.card title="¿Olvidaste tu contraseña?" subtitle="Escribe tu correo y te enviaremos un enlace para crear una nueva." route="POST /forgot-password">
        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-3.5">
            @csrf
            <x-ui.input label="Correo electrónico" name="email" type="email" :value="old('email')" placeholder="tu@correo.com" required autofocus />
            <x-ui.button type="submit" size="lg">Enviar enlace</x-ui.button>
        </form>
        <a href="{{ route('login') }}" class="text-sm font-medium">‹ Volver a ingresar</a>
    </x-auth.card>
</x-layouts::portal>
