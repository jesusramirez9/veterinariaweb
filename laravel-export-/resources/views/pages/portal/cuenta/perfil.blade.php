<?php

use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::portal')] #[Title('Mi perfil')] class extends Component {
    public array $profile = [];
    public array $pw = ['current_password' => '', 'password' => '', 'password_confirmation' => ''];
    public string $code = '';
    public bool $showCodes = false;
    public string $saved = '';
    public string $pwSaved = '';

    public function mount(): void
    {
        $u = auth()->user();
        $this->profile = ['name' => $u->name, 'email' => $u->email, 'phone' => (string) $u->phone, 'address' => (string) $u->address];
    }

    public function saveProfile(UpdatesUserProfileInformation $updater): void
    {
        $this->resetErrorBag();
        $updater->update(auth()->user(), $this->profile);
        $this->saved = auth()->user()->fresh()->hasVerifiedEmail() ? 'Guardado.' : 'Guardado. Te enviamos un enlace para verificar tu nuevo correo.';
    }

    public function savePassword(UpdatesUserPasswords $updater): void
    {
        $this->resetErrorBag();
        try {
            $updater->update(auth()->user(), $this->pw);
        } catch (ValidationException $e) {
            $this->reset('pw');
            throw $e;
        }
        $this->reset('pw');
        $this->pwSaved = 'Contraseña actualizada.';
    }

    // Fortify exige confirmar la contraseña antes de gestionar 2FA ('confirmPassword' => true)
    private function ensurePasswordConfirmed(): bool
    {
        $confirmedAt = session('auth.password_confirmed_at', 0);
        if (time() - $confirmedAt < config('auth.password_timeout', 10800)) {
            return true;
        }
        session()->put('url.intended', route('cuenta.perfil'));
        $this->redirectRoute('password.confirm');

        return false;
    }

    public function enable2fa(EnableTwoFactorAuthentication $enable): void
    {
        if ($this->ensurePasswordConfirmed()) {
            $enable(auth()->user());
        }
    }

    public function confirm2fa(ConfirmTwoFactorAuthentication $confirm): void
    {
        $confirm(auth()->user(), $this->code);
        $this->reset('code');
        $this->showCodes = true;
    }

    public function regenerate(GenerateNewRecoveryCodes $generate): void
    {
        if ($this->ensurePasswordConfirmed()) {
            $generate(auth()->user());
            $this->showCodes = true;
        }
    }

    public function disable2fa(DisableTwoFactorAuthentication $disable): void
    {
        if ($this->ensurePasswordConfirmed()) {
            $disable(auth()->user());
            $this->showCodes = false;
        }
    }

    public function with(): array
    {
        $u = auth()->user()->fresh();
        $estado = ! $u->two_factor_secret ? 'off' : ($u->two_factor_confirmed_at ? 'on' : 'setup');

        return ['tf' => $estado, 'user' => $u];
    }
};
?>

<x-layouts::cuenta>
    <h1 class="text-[26px] font-bold tracking-tight">Mi perfil</h1>
    <x-ui.card>
        <div class="flex flex-wrap items-start justify-between gap-2.5"><span class="flex flex-col gap-0.5"><span class="text-base font-semibold">Información del perfil</span><span class="text-[13px] text-muted">Tu nombre, correo y datos de contacto.</span></span><x-ui.route>PUT /user/profile-information</x-ui.route></div>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-ui.input label="Nombre completo" name="name" wire:model="profile.name" />
            <x-ui.input label="Correo electrónico" name="email" type="email" wire:model="profile.email" />
            <x-ui.input label="Celular" name="phone" wire:model="profile.phone" />
            <x-ui.input label="Dirección" name="address" wire:model="profile.address" />
        </div>
        <div class="flex items-center gap-2.5"><x-ui.button wire:click="saveProfile">Guardar</x-ui.button><span class="text-[13px] text-ok-700">{{ $saved }}</span></div>
    </x-ui.card>

    <x-ui.card>
        <div class="flex flex-wrap items-start justify-between gap-2.5"><span class="flex flex-col gap-0.5"><span class="text-base font-semibold">Actualizar contraseña</span><span class="text-[13px] text-muted">Usa una contraseña larga que no uses en otros sitios.</span></span><x-ui.route>PUT /user/password</x-ui.route></div>
        <form wire:submit="savePassword" class="flex flex-col gap-3">
            <div class="grid gap-3 sm:grid-cols-3">
                <x-ui.input label="Contraseña actual" name="current_password" type="password" wire:model="pw.current_password" autocomplete="current-password" />
                <x-ui.input label="Nueva contraseña" name="password" type="password" wire:model="pw.password" autocomplete="new-password" />
                <x-ui.input label="Confirmar contraseña" name="password_confirmation" type="password" wire:model="pw.password_confirmation" autocomplete="new-password" />
            </div>
            <div class="flex items-center gap-2.5"><x-ui.button type="submit">Actualizar contraseña</x-ui.button><span class="text-[13px] text-ok-700">{{ $pwSaved }}</span></div>
        </form>
    </x-ui.card>

    <x-ui.card>
        <div class="flex flex-wrap items-start justify-between gap-2.5">
            <span class="flex flex-col gap-0.5">
                <span class="flex items-center gap-2.5 text-base font-semibold">Autenticación en dos pasos
                    <x-ui.badge :tone="['off' => 'mute', 'setup' => 'warn', 'on' => 'ok'][$tf]">{{ ['off' => 'Desactivada', 'setup' => 'Pendiente de confirmar', 'on' => 'Activada'][$tf] }}</x-ui.badge>
                </span>
                <span class="text-[13px] leading-snug text-muted">{{ $tf === 'setup' ? 'Termina de configurar la verificación en dos pasos.' : 'Al ingresar te pediremos un código de tu app de autenticación.' }}</span>
            </span>
            <x-ui.route>/user/two-factor-authentication</x-ui.route>
        </div>

        @if ($tf === 'off')
            <x-ui.button wire:click="enable2fa" class="self-start">Activar</x-ui.button>
        @elseif ($tf === 'setup')
            <div class="flex flex-wrap items-start gap-5">
                <div class="size-[180px] flex-none rounded-[10px] border border-line bg-white p-2 [&_svg]:size-full">{!! $user->twoFactorQrCodeSvg() !!}</div>
                <div class="flex flex-[1_1_240px] flex-col gap-3">
                    <span class="text-sm leading-relaxed text-ink-2">1. Escanea el código QR con Google Authenticator, Microsoft Authenticator o 1Password.<br>2. Escribe el código de 6 dígitos que muestra la app.</span>
                    <span class="text-[13px] text-muted">Clave de configuración: <span class="font-mono text-ink">{{ decrypt($user->two_factor_secret) }}</span></span>
                    <form wire:submit="confirm2fa" class="flex flex-wrap gap-2">
                        <input wire:model="code" inputmode="numeric" maxlength="6" placeholder="123456" class="w-[150px] rounded-[9px] border border-line-2 px-3 py-[11px] font-mono tracking-[.25em] outline-none">
                        <x-ui.button type="submit">Confirmar</x-ui.button>
                        <x-ui.button variant="secondary" wire:click="disable2fa">Cancelar</x-ui.button>
                    </form>
                    @error('code') <x-ui.alert>{{ $message }}</x-ui.alert> @enderror
                </div>
            </div>
        @else
            @if ($showCodes)
                <span class="text-sm leading-relaxed text-ink-2">Guarda estos códigos de recuperación en un lugar seguro. Cada uno sirve una sola vez si pierdes acceso a tu app de autenticación.</span>
                <div class="grid grid-cols-[repeat(auto-fill,minmax(140px,1fr))] gap-2 rounded-[10px] bg-[#f7f5f1] p-3.5">
                    @foreach ($user->recoveryCodes() as $c) <span class="font-mono text-[13px]">{{ $c }}</span> @endforeach
                </div>
            @endif
            <div class="flex flex-wrap gap-2">
                @if ($showCodes)
                    <x-ui.button variant="secondary" wire:click="regenerate">Regenerar códigos</x-ui.button>
                @else
                    <x-ui.button variant="secondary" wire:click="$set('showCodes', true)">Mostrar códigos de recuperación</x-ui.button>
                @endif
                <x-ui.button variant="danger" wire:click="disable2fa">Desactivar</x-ui.button>
            </div>
        @endif
    </x-ui.card>
</x-layouts::cuenta>
