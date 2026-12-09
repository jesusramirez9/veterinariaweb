# Clínica Huellas · Laravel 12 + Livewire 4 + Tailwind CSS 4

Código para implementar el **Portal del cliente** y el **Panel veterinario** diseñados en este proyecto. Está pensado para copiarse sobre una instalación nueva de Laravel.

Estado: autenticación, portal y 7 módulos del panel listos. El resto de módulos del panel muestra una pantalla "pendiente" con instrucciones, y su diseño está en `Panel Veterinario v2.dc.html`.

## Stack

- **Laravel 12** (PHP 8.3+)
- **Livewire 4**: componentes de un solo archivo (PHP + Blade), `Route::livewire()`, namespaces `pages::` y `layouts::`. Incluye Alpine.js.
- **Tailwind CSS 4** con `@tailwindcss/vite`. Los tokens del diseño están en `@theme` dentro de `resources/css/app.css`, sin `tailwind.config.js`.
- **Laravel Fortify** (sin interfaz propia): login, registro, verificación de correo, recuperación de contraseña, confirmación de contraseña y verificación en dos pasos.
- **spatie/laravel-permission**: roles y permisos `ver-{modulo}`.

## Instalación

```bash
laravel new huellas            # elige "None" como starter kit
cd huellas

composer require livewire/livewire:^4.0 laravel/fortify spatie/laravel-permission
npm install tailwindcss @tailwindcss/vite

php artisan fortify:install    # genera las acciones y el provider de Fortify
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan livewire:publish --config
```

Copia el contenido de esta carpeta sobre el proyecto y sobrescribe los archivos cuando te lo pida.

### Ajustes manuales

**`vite.config.js`**
```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({ input: ['resources/css/app.css', 'resources/js/app.js'], refresh: true }),
        tailwindcss(),
    ],
});
```

**`bootstrap/app.php`**: alias de los middleware de spatie.
```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
        'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
    ]);
})
```

**`bootstrap/providers.php`**: debe incluir `App\Providers\FortifyServiceProvider::class`.

**`config/fortify.php`**: reemplaza `home`, `username` y `features` con el bloque de `config/fortify-features.php.txt`.

**`config/livewire.php`**
```php
'component_layout' => 'layouts::portal',
'make_command' => ['type' => 'sfc', 'emoji' => false],
```
Los componentes de este paquete no llevan el prefijo ⚡ en el nombre de archivo. Si tu versión de Livewire no los encuentra, renómbralos con el prefijo, por ejemplo `⚡inicio.blade.php`.

**`.env`**
```
APP_LOCALE=es
APP_FAKER_LOCALE=es_PE
APP_TIMEZONE=America/Lima
```
Para los mensajes de validación en español: `composer require laravel-lang/common --dev && php artisan lang:add es`.

### Base de datos y arranque

```bash
php artisan migrate --seed
composer run dev
```

Usuarios de prueba (contraseña `password`):

| Usuario | Rol | Entra a |
|---|---|---|
| laura@huellas.vet | Administrador + Veterinario | `/admin` |
| andres@huellas.vet | Veterinario | `/admin` |
| carla@huellas.vet | Recepción | `/admin` |
| ana.torres@mail.com | Cliente (con 2 mascotas) | `/cuenta` |

Después de iniciar sesión, `App\Http\Responses\LoginResponse` envía al personal a `/admin` y a los clientes a `/cuenta`.

## Estructura

```
app/
  Actions/Fortify/          CreateNewUser (DNI, celular, términos), UpdateUserProfileInformation
  Enums/                    EstadoCita, EstadoPedido (etiqueta, color de etiqueta y siguiente estado)
  Http/Responses/           LoginResponse
  Models/                   User, Mascota, Vacuna, Consulta, Cita, Servicio, Sucursal, Producto, Pedido, PedidoItem, Reclamacion
  Providers/                AppServiceProvider (@soles, layouts::, Gate::before), FortifyServiceProvider (vistas, límites de intentos)
  Support/Cart.php          carrito en sesión (sirve para invitados y clientes)
config/clinica.php          menú del panel → rutas y permisos; permisos por rol; horarios
database/                   2 migraciones + seeders (roles y datos demo)
resources/
  css/app.css               Tailwind 4: @theme con colores, fuentes y utilidades striped
  views/
    layouts/                portal, cuenta (subnavegación del cliente), admin (menú lateral que se vuelve cajón en móvil)
    components/ui/          button, input, select, textarea, checkbox, badge, card, stat, alert, empty, placeholder, steps, toggle, route
    components/portal/      cart-button, cart-drawer (Livewire)
    auth/                   7 vistas Fortify
    errors/                 404, 419, 429, 500
    pages/portal/           inicio, tienda, producto, checkout, reservar, reclamaciones, bienvenida, cuenta/*
    pages/admin/            dashboard, agenda, reservas, pacientes, ficha, tienda, inventario, usuarios, pendiente
routes/web.php
```

## Pantallas

**Portal** (`pages::portal.*`)
- Visitante: inicio, tienda con búsqueda y categorías en la URL, detalle de producto, carrito lateral, compra como invitado en 3 pasos (boleta o factura), Libro de Reclamaciones con número correlativo.
- Autenticación (Fortify): ingresar, verificación en dos pasos, crear cuenta, verificar correo, recuperar y restablecer contraseña, confirmar contraseña.
- Cliente (`auth` + `verified`): resumen, mascotas (crear, editar y eliminar), citas (cancelar, reprogramar vía `/reservar?cita=ID`, teleconsulta), pedidos con seguimiento, perfil (datos, contraseña, verificación en dos pasos con QR y códigos de recuperación).
- Reserva en 4 pasos: los horarios ocupados se calculan desde la tabla `citas` por sede y día.

**Panel** (`pages::admin.*`). Cada ruta usa `can:ver-{modulo}` y el menú lateral solo muestra lo permitido.
- Resumen: indicadores del día, citas de hoy con cambio de estado al hacer clic, alertas de stock.
- Agenda: columnas por veterinario y bloques ubicados según hora y duración.
- Reservas online: citas hechas desde el portal, para aceptar o rechazar. Se actualiza cada 30 s.
- Pacientes: búsqueda, filtro por especie y paginación. La ficha incluye historia clínica y vacunas.
- Tienda: pedidos del portal con avance de estado.
- Inventario: stock contra mínimo y caducidad.
- Usuarios y roles: matriz de permisos editable sobre spatie.

**Pendientes en código**, con el diseño ya hecho en el `.dc.html`: emergencias, clientes, hospitalización, cirugías, laboratorio, certificados, mensajería, peluquería, caja, facturación, SUNAT, compras, gastos, reportes, sucursales, auditoría, configuración. En el portal faltan planes de salud, pagos pendientes y la sala de teleconsulta.

Para implementar un módulo pendiente:
1. Crea `resources/views/pages/admin/{id}.blade.php` copiando la estructura de `inventario.blade.php`.
2. Añade `'page' => '{id}'` a su entrada en `config/clinica.php`.

## Integraciones (marcadas con `TODO`)

- Pasarela de pagos: Niubiz, Izipay, Yape o Plin, en `checkout.blade.php`.
- Comprobantes electrónicos SUNAT mediante un proveedor OSE o PSE.
- WhatsApp Business: confirmación de citas y estado de pedidos.
- Videollamada para teleconsulta (Daily o Twilio).
- Correos: `CitaConfirmada`, `PedidoConfirmado` y `RecordatorioVacuna`. El diseño está en `Correos.dc.html`. Para verificación y restablecimiento de contraseña, personaliza con `VerifyEmail::toMailUsing` y `ResetPassword::toMailUsing`.

## Diseño de referencia

`Portal Cliente v2.dc.html`, `Panel Veterinario v2.dc.html`, `Correos.dc.html` y `HANDOFF.md` en la raíz del proyecto. Las clases de Tailwind reproducen los valores exactos del diseño: espaciados, radios de 9, 12 y 14 px, y colores en `oklch`.
