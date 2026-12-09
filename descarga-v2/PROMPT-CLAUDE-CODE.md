# Prompt para Claude Code

Copia este archivo y la carpeta completa en la raíz de tu proyecto Laravel. Luego, en Claude Code, escribe:

> Lee `PROMPT-CLAUDE-CODE.md` y ejecútalo.

---

## Tarea

Construye el sistema de **Clínica Veterinaria Huellas**: un panel administrativo para el personal y un portal para los clientes. Usa como especificación visual y funcional estos archivos de diseño:

- `Panel Veterinario v2.dc.html`: panel administrativo (25 módulos).
- `Portal Cliente v2.dc.html`: portal del cliente (visitante, compra como invitado, autenticación, cuenta).
- `Correos.dc.html`: 5 correos transaccionales.
- `HANDOFF.md`: rutas, modelos, permisos, tokens de diseño e integraciones.

Los `.dc.html` se abren en el navegador; necesitan `support.js` en la misma carpeta. Léelos como **código fuente**, no como capturas: el marcado está en el bloque `<x-dc>` y la lógica en `class Component`. Ahí están los textos, datos de ejemplo, estados y flujos exactos.

## Stack (obligatorio)

- Laravel 12, PHP 8.3+
- Livewire 4: componentes de un solo archivo en `resources/views/pages/**`, `Route::livewire()`, Alpine incluido
- Tailwind CSS 4 con `@tailwindcss/vite`; tokens en `@theme` dentro de `resources/css/app.css`, sin `tailwind.config.js`
- Laravel Fortify para toda la autenticación, sin starter kit de UI
- spatie/laravel-permission para roles y permisos `ver-{modulo}`
- MySQL o PostgreSQL; moneda PEN (`S/ 1,234.50`), IGV 18 %, `APP_LOCALE=es`, `APP_TIMEZONE=America/Lima`

## Punto de partida

La carpeta `laravel-export/` ya contiene una base funcional. **Úsala, no empieces de cero**:

- Fortify configurado: vistas, `CreateNewUser` con DNI, celular y términos, verificación en dos pasos y `LoginResponse` que envía al personal a `/admin` y al cliente a `/cuenta`.
- Migraciones, modelos, enums (`EstadoCita`, `EstadoPedido`), seeders con roles y datos demo.
- Layouts `portal`, `cuenta` y `admin`, y los componentes `x-ui.*` (button, input, badge, card…).
- Portal completo: inicio, tienda, producto, carrito, checkout, reservar, reclamaciones, bienvenida, cuenta (resumen, mascotas, citas, pedidos, perfil).
- Panel: dashboard, agenda, reservas, pacientes (lista y ficha), tienda, inventario, usuarios y roles.
- `config/clinica.php` genera el menú, las rutas y los permisos del panel.

Sigue los pasos de `laravel-export/README.md` para instalarla.

## Qué falta construir

Hazlo en este orden y confirma al terminar cada bloque.

1. **Instalar y verificar la base.** Corrige lo que no compile o no funcione con las versiones actuales de Livewire 4 y Tailwind 4, por ejemplo el prefijo ⚡ en los componentes o la sintaxis de `#[Layout]`. Ejecuta `migrate --seed` y comprueba el login de los 4 usuarios demo.
2. **Panel: operación diaria.** Emergencias (triaje), caja (apertura, movimientos, cierre por método de pago), facturación, comprobantes SUNAT (lista con estado, XML y CDR simulados).
3. **Panel: clínica.** Clientes, hospitalización, cirugías con checklist, laboratorio, certificados.
4. **Panel: el resto.** Mensajería, peluquería y guardería, compras, gastos, reportes, sucursales, auditoría (spatie/laravel-activitylog), configuración.
5. **Portal: lo que falta.** Planes de salud con suscripción, pagos pendientes, comprobantes, mensajes, sala de teleconsulta.
6. **Correos.** Notificaciones `CitaConfirmada`, `RecordatorioVacuna` (job diario) y `PedidoConfirmado`; personaliza `VerifyEmail` y `ResetPassword` con el diseño de `Correos.dc.html`.

Para cada módulo del panel, crea `resources/views/pages/admin/{id}.blade.php` y añade `'page' => '{id}'` en `config/clinica.php`. Si necesitas tablas nuevas, crea migración, modelo y seeder demo.

## Reglas

- Fidelidad visual: replica tipografía (Figtree, JetBrains Mono para cifras), colores `oklch`, radios (9 px en controles, 12–14 px en tarjetas), espaciados y textos del `.dc.html`. Conserva los textos en español tal cual.
- Responsive: el menú lateral del panel se vuelve cajón por debajo de `lg`, y las tablas hacen scroll horizontal.
- Toda ruta del panel lleva `can:ver-{modulo}`, y el menú solo muestra lo permitido.
- Valida en el servidor con mensajes en español. Usa transacciones en ventas, caja y stock.
- Las integraciones externas (SUNAT OSE/PSE, Niubiz/Izipay, Yape/Plin, WhatsApp Business, videollamada) van detrás de una interfaz en `app/Contracts` con una implementación *fake*, marcadas con `TODO`.
- Escribe tests Pest para autenticación, reserva de cita, checkout y permisos por rol.
- No inventes módulos ni campos que no estén en el diseño o en `HANDOFF.md`. Si algo es ambiguo, pregunta.
