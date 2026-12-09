<x-layouts::portal title="Verificación en dos pasos">
    <x-auth.card title="Verificación en dos pasos" route="POST /two-factor-challenge">
        <div x-data="{ recovery: false }" class="flex flex-col gap-4">
            <p class="text-sm leading-relaxed text-ink-3" x-text="recovery ? 'Escribe uno de tus códigos de recuperación de emergencia.' : 'Abre tu app de autenticación y escribe el código de 6 dígitos.'"></p>
            @if ($errors->any()) <x-ui.alert>{{ $errors->first() }}</x-ui.alert> @endif
            <form method="POST" action="{{ url('/two-factor-challenge') }}" class="flex flex-col gap-3.5">
                @csrf
                <div x-show="! recovery"><x-ui.input label="Código de autenticación" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="123456" class="font-mono text-lg tracking-[.3em]" x-bind:disabled="recovery" /></div>
                <div x-show="recovery" x-cloak><x-ui.input label="Código de recuperación" name="recovery_code" placeholder="abcde-12345" class="font-mono" x-bind:disabled="! recovery" /></div>
                <x-ui.button type="submit" size="lg">Ingresar</x-ui.button>
            </form>
            <button type="button" x-on:click="recovery = ! recovery" class="text-center text-sm font-medium text-brand-500" x-text="recovery ? 'Usar el código de la app' : 'Usar un código de recuperación'"></button>
        </div>
    </x-auth.card>
</x-layouts::portal>
