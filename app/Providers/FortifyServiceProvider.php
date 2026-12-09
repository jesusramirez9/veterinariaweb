<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\PasskeyLoginResponse;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Personal → /admin, clientes → /cuenta
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(TwoFactorLoginResponseContract::class, LoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Se registra en boot() para sobrescribir el binding del paquete laravel/passkeys.
        $this->app->singleton(PasskeyLoginResponseContract::class, PasskeyLoginResponse::class);

        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        $this->configureViews();
        $this->configureMails();
        $this->configureRateLimiting();
    }

    /**
     * Vistas Blade de autenticación (Fortify no trae interfaz propia).
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::registerView(fn () => view('auth.register'));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::verifyEmailView(fn () => view('auth.verify-email'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));
    }

    /**
     * Límites de intentos para login, 2FA y passkeys.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip()
            );
        });
    }

    /**
     * Correos de seguridad con el diseño de Correos.dc.html.
     */
    private function configureMails(): void
    {
        $expira = (int) config('auth.verification.expire', 60);
        $pie = 'Correo de seguridad: se envía aunque hayas desactivado las notificaciones.';

        VerifyEmail::toMailUsing(fn (User $user, string $url) => (new MailMessage)
            ->subject('Verifica tu correo electrónico')
            ->view('mail.huellas', [
                'title' => 'Confirma tu correo, '.str($user->name)->before(' '),
                'intro' => 'Gracias por crear tu cuenta. Confirma tu correo para reservar citas y ver el historial de tus mascotas.',
                'cta' => 'Verificar mi correo',
                'url' => $url,
                'note' => 'El enlace vence en '.$expira.' minutos. Si no creaste esta cuenta, ignora este mensaje.',
                'footer' => $pie,
            ]));

        ResetPassword::toMailUsing(fn (User $user, string $token) => (new MailMessage)
            ->subject('Restablece tu contraseña')
            ->view('mail.huellas', [
                'title' => 'Restablece tu contraseña',
                'intro' => 'Recibimos una solicitud para cambiar la contraseña de tu cuenta. Haz clic en el botón para crear una nueva.',
                'cta' => 'Crear nueva contraseña',
                'url' => route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]),
                'note' => 'El enlace vence en '.config('auth.passwords.users.expire', 60).' minutos. Si no solicitaste el cambio, tu contraseña actual sigue siendo válida.',
                'footer' => $pie,
            ]));
    }
}
