// Livewire 4 incluye Alpine.js; no hace falta importarlo aparte.
import { PasskeyExistsError, Passkeys, ServerError, UnexpectedResponseError, UserCancelledError } from '@laravel/passkeys';

const mensajeError = (error) => {
    if (error instanceof UserCancelledError) {
        return null;
    }
    if (error instanceof ServerError && error.status === 419) {
        return 'Tu sesión expiró. Recarga la página e inténtalo de nuevo.';
    }
    if (error instanceof PasskeyExistsError) {
        return 'Ya registraste una passkey en este dispositivo.';
    }

    return 'No pudimos usar la passkey. Inténtalo de nuevo o usa tu contraseña.';
};

const irA = (url) => {
    window.location.href = url ?? '/';
};

document.addEventListener('alpine:init', () => {
    // Ingresar con passkey (Fortify: POST /passkeys/login)
    window.Alpine.data('passkeyLogin', () => ({
        supported: false,
        loading: false,
        error: null,

        init() {
            this.supported = Passkeys.isSupported();
            if (!this.supported) {
                return;
            }
            // Muestra las passkeys guardadas en el autocompletado del campo de correo.
            Passkeys.autofill({ remember: () => this.remember() })
                .then((r) => r && irA(r.redirect))
                .catch(() => {});
        },

        remember() {
            return this.$root.closest('form, section')?.querySelector('input[name="remember"]')?.checked ?? false;
        },

        async verify() {
            this.loading = true;
            this.error = null;
            try {
                Passkeys.cancel();
                const r = await Passkeys.verify({ remember: () => this.remember() });
                irA(r.redirect);
            } catch (e) {
                if (e instanceof UnexpectedResponseError && e.redirected) {
                    return irA(e.url);
                }
                this.error = mensajeError(e);
            } finally {
                this.loading = false;
            }
        },
    }));

    // Confirmar la contraseña con una passkey (Fortify: POST /passkeys/confirm)
    window.Alpine.data('passkeyConfirm', () => ({
        supported: false,
        loading: false,
        error: null,

        init() {
            this.supported = Passkeys.isSupported();
        },

        async verify() {
            this.loading = true;
            this.error = null;
            try {
                const r = await Passkeys.verify({ routes: { options: '/passkeys/confirm/options', submit: '/passkeys/confirm' } });
                irA(r.redirect);
            } catch (e) {
                this.error = mensajeError(e);
            } finally {
                this.loading = false;
            }
        },
    }));

    // Registrar una passkey desde "Mi perfil" (Fortify: POST /user/passkeys)
    window.Alpine.data('passkeyRegister', () => ({
        supported: false,
        loading: false,
        error: null,

        init() {
            this.supported = Passkeys.isSupported();
        },

        async register(name) {
            this.loading = true;
            this.error = null;
            try {
                await Passkeys.register({ name });
                this.$wire.passkeyRegistrada();
            } catch (e) {
                this.error = mensajeError(e);
            } finally {
                this.loading = false;
            }
        },
    }));
});
