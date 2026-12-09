<x-layouts::portal title="Crear cuenta">
    <x-auth.card title="Crea tu cuenta" subtitle="Para reservar citas, ver el carnet de tus mascotas y seguir tus pedidos." route="POST /register" width="max-w-[560px]">
        <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-3.5">
            @csrf
            <x-ui.input label="Nombre completo" name="name" :value="old('name')" placeholder="Ana Torres Ríos" required autofocus />
            <div class="grid gap-3 sm:grid-cols-2">
                <x-ui.input label="DNI / CE" name="document" :value="old('document')" placeholder="8 dígitos" required />
                <x-ui.input label="Celular" name="phone" :value="old('phone')" placeholder="987 654 321" required />
            </div>
            <x-ui.input label="Correo electrónico" name="email" type="email" :value="old('email')" placeholder="tu@correo.com" required autocomplete="username" />
            <div class="grid gap-3 sm:grid-cols-2">
                <x-ui.input label="Contraseña" name="password" type="password" placeholder="Mínimo 8 caracteres" required autocomplete="new-password" />
                <x-ui.input label="Confirmar contraseña" name="password_confirmation" type="password" placeholder="Repite la contraseña" required autocomplete="new-password" />
            </div>
            <x-ui.checkbox name="terms">Acepto los términos y condiciones y la política de privacidad (Ley N.° 29733).</x-ui.checkbox>
            <x-ui.checkbox name="marketing">Quiero recibir recordatorios de vacunas y promociones por WhatsApp.</x-ui.checkbox>
            <x-ui.button type="submit" size="lg">Crear cuenta</x-ui.button>
        </form>
        <p class="text-center text-sm text-ink-3">¿Ya tienes cuenta? <a href="{{ route('login') }}" class="font-semibold">Ingresa</a></p>
    </x-auth.card>
</x-layouts::portal>
