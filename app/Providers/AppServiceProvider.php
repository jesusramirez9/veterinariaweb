<?php

namespace App\Providers;

use App\Contracts\FacturacionElectronica;
use App\Contracts\FirmaDigital;
use App\Contracts\PasarelaPagos;
use App\Contracts\VideoLlamada;
use App\Contracts\WhatsApp;
use App\Models\User;
use App\Services\Fake\FakeFacturacionElectronica;
use App\Services\Fake\FakeFirmaDigital;
use App\Services\Fake\FakePasarelaPagos;
use App\Services\Fake\FakeVideoLlamada;
use App\Services\Fake\FakeWhatsApp;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Integraciones externas. TODO: reemplazar las implementaciones falsas por las reales.
        $this->app->singleton(FacturacionElectronica::class, FakeFacturacionElectronica::class);
        $this->app->singleton(PasarelaPagos::class, FakePasarelaPagos::class);
        $this->app->singleton(WhatsApp::class, FakeWhatsApp::class);
        $this->app->singleton(VideoLlamada::class, FakeVideoLlamada::class);
        $this->app->singleton(FirmaDigital::class, FakeFirmaDigital::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Livewire 4 ya registra los namespaces de Blade layouts:: y pages::
        // (<x-layouts::portal>, <x-layouts::admin>, <x-layouts::cuenta>).

        // @soles($monto) → S/ 1,234.50
        Blade::directive('soles', fn (string $e) => "<?php echo 'S/ '.number_format((float) ($e), 2); ?>");

        // El Administrador tiene todos los permisos (spatie/laravel-permission)
        Gate::before(fn (User $user) => $user->hasRole('Administrador') ? true : null);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
