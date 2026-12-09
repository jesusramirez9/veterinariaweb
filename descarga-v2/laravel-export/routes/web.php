<?php

use Illuminate\Support\Facades\Route;

// ── Portal público (visitante) ───────────────────────────────
Route::livewire('/', 'pages::portal.inicio')->name('inicio');
Route::livewire('/tienda', 'pages::portal.tienda.index')->name('tienda');
Route::livewire('/tienda/{producto:slug}', 'pages::portal.tienda.show')->name('tienda.show');
Route::livewire('/checkout', 'pages::portal.checkout')->name('checkout');
Route::livewire('/libro-de-reclamaciones', 'pages::portal.reclamaciones')->name('reclamaciones');

// ── Cliente autenticado (Fortify + verified) ─────────────────
Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('/bienvenida', 'pages::portal.bienvenida')->name('bienvenida');
    Route::livewire('/reservar', 'pages::portal.reservar')->name('reservar');

    Route::prefix('cuenta')->name('cuenta.')->group(function () {
        Route::livewire('/', 'pages::portal.cuenta.resumen')->name('resumen');
        Route::livewire('/mascotas/{mascota?}', 'pages::portal.cuenta.mascotas')->name('mascotas');
        Route::livewire('/citas', 'pages::portal.cuenta.citas')->name('citas');
        Route::livewire('/pedidos', 'pages::portal.cuenta.pedidos')->name('pedidos');
        Route::livewire('/perfil', 'pages::portal.cuenta.perfil')->name('perfil');
    });
});

// ── Panel administrativo (spatie/laravel-permission) ─────────
Route::middleware(['auth', 'verified', 'role:'.implode('|', array_keys(config('clinica.roles')))])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        foreach (config('clinica.menu') as $items) {
            foreach ($items as $item) {
                Route::livewire($item['id'] === 'dashboard' ? '/' : '/'.$item['id'], 'pages::admin.'.($item['page'] ?? 'pendiente'))
                    ->middleware('can:ver-'.$item['id'])
                    ->name($item['id']);
            }
        }

        Route::livewire('/pacientes/{mascota}', 'pages::admin.pacientes.show')
            ->middleware('can:ver-pacientes')
            ->name('pacientes.show');
    });
