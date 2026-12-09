<?php

use App\Http\Controllers\AdjuntoController;
use App\Http\Controllers\ComprobanteController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\SuscripcionController;
use Illuminate\Support\Facades\Route;

// ── Portal público (visitante) ───────────────────────────────
Route::livewire('/', 'pages::portal.inicio')->name('inicio');
Route::livewire('/tienda', 'pages::portal.tienda.index')->name('tienda');
Route::livewire('/tienda/{producto:slug}', 'pages::portal.tienda.show')->name('tienda.show');
Route::livewire('/checkout', 'pages::portal.checkout')->name('checkout');
Route::livewire('/planes', 'pages::portal.planes')->name('planes');
Route::livewire('/libro-de-reclamaciones', 'pages::portal.reclamaciones')->name('reclamaciones');
Route::view('/sin-conexion', 'offline')->name('offline');

// ── Cliente autenticado (Fortify + verified) ─────────────────
Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('/bienvenida', 'pages::portal.bienvenida')->name('bienvenida');
    Route::livewire('/reservar', 'pages::portal.reservar')->name('reservar');
    Route::post('/planes/{plan:slug}/suscripciones', [SuscripcionController::class, 'store'])->name('planes.suscribir');
    Route::delete('/suscripciones/{suscripcion}', [SuscripcionController::class, 'destroy'])->name('suscripciones.cancelar');
    Route::post('/pagos/{factura}', [PagoController::class, 'store'])->name('pagos.pagar');
    Route::livewire('/teleconsulta/{cita}', 'pages::portal.teleconsulta')->name('teleconsulta');
    Route::get('/adjuntos/{adjunto}', [AdjuntoController::class, 'show'])->name('adjuntos.show');

    Route::prefix('cuenta')->name('cuenta.')->group(function () {
        Route::livewire('/', 'pages::portal.cuenta.resumen')->name('resumen');
        Route::livewire('/resumen', 'pages::portal.cuenta.resumen');
        Route::livewire('/mascotas/{mascota?}', 'pages::portal.cuenta.mascotas')->name('mascotas');
        Route::livewire('/citas', 'pages::portal.cuenta.citas')->name('citas');
        Route::livewire('/plan', 'pages::portal.cuenta.plan')->name('plan');
        Route::livewire('/pagos', 'pages::portal.cuenta.pagos')->name('pagos');
        Route::livewire('/pedidos', 'pages::portal.cuenta.pedidos')->name('pedidos');
        Route::livewire('/comprobantes', 'pages::portal.cuenta.comprobantes')->name('comprobantes');
        Route::livewire('/mensajes', 'pages::portal.cuenta.mensajes')->name('mensajes');
        Route::livewire('/perfil', 'pages::portal.cuenta.perfil')->name('perfil');
    });

    // PDF / XML / CDR (el controlador valida que sea del cliente o personal autorizado)
    Route::get('/comprobantes/{comprobante}/{formato}', [ComprobanteController::class, 'descargar'])
        ->whereIn('formato', ['pdf', 'xml', 'cdr'])->name('comprobantes.descargar');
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

        Route::post('/vista-previa/salir', function () {
            session()->forget('panel_como');

            return redirect()->route('admin.usuarios');
        })->name('vista-previa.salir');
    });

Route::middleware(['auth', 'verified', 'can:ver-facturacion'])
    ->get('/admin/facturas/{factura}/pdf', [ComprobanteController::class, 'factura'])
    ->name('facturas.pdf');

Route::middleware(['auth', 'verified', 'can:ver-certificados'])
    ->get('/admin/certificados/{certificado}/pdf', [ComprobanteController::class, 'certificado'])
    ->name('certificados.pdf');
