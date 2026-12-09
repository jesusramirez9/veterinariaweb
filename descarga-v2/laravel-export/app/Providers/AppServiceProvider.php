<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // <x-layouts::portal>, <x-layouts::admin>
        Blade::anonymousComponentPath(resource_path('views/layouts'), 'layouts');

        // @soles($monto) → S/ 1,234.50
        Blade::directive('soles', fn (string $e) => "<?php echo 'S/ '.number_format((float) ($e), 2); ?>");

        // El Administrador tiene todos los permisos (spatie/laravel-permission)
        Gate::before(fn ($user) => $user->hasRole('Administrador') ? true : null);
    }
}
