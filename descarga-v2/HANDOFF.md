# Handoff · Clínica Huellas (panel + portal)

Stack objetivo: **Laravel 12 + Livewire 4 + Tailwind CSS 4**, **Fortify** (autenticación), **spatie/laravel-permission** (roles). Código base en `laravel-export/`; instrucciones para Claude Code en `PROMPT-CLAUDE-CODE.md`. Moneda PEN (S/), IGV 18 %, comprobantes electrónicos SUNAT.

## Archivos de diseño

| Archivo | Qué es |
|---|---|
| `Panel Veterinario v2.dc.html` | Panel administrativo (personal de la clínica). 25 módulos. Responsive: menú lateral se vuelve cajón bajo 900 px. |
| `Portal Cliente v2.dc.html` | Extranet del cliente: visitante, compra como invitado, Fortify, cuenta. |
| `Correos.dc.html` | 5 correos transaccionales. |
| `Panel Veterinario.dc.html`, `Portal Cliente.dc.html` | Versiones anteriores (referencia). |

Integración demo: el portal escribe reservas y pedidos en `localStorage['huellas-sync-v1']`; el panel los lee en **Reservas online** y **Tienda → Pedidos del portal web**. En producción esto es la misma base de datos.

## Diseño (tokens usados inline)

- Tipografía: Figtree 400–700; JetBrains Mono para cifras, códigos y fechas.
- Fondo `#f6f5f2`, superficie `#fff`, borde `#e6e3dc`, texto `#1f1d1a`, secundario `#6b665e`.
- Acento `oklch(0.48 0.09 175)` (hover `0.42`). Chips de estado: ok 160°, info 240°, alerta 70–80°, error 25°.
- Radios: 8–9 px controles, 12–14 px tarjetas, 20 px chips. Sin sombras salvo menús flotantes.

## Autenticación (Fortify)

`config/fortify.php` → features: `registration`, `resetPasswords`, `emailVerification`, `updateProfileInformation`, `updatePasswords`, `twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true])`. `username` = `email`.

| Pantalla (portal) | Ruta Fortify | Vista a registrar |
|---|---|---|
| Ingresar | `GET/POST /login` | `Fortify::loginView` |
| Verificación en dos pasos | `GET/POST /two-factor-challenge` | `Fortify::twoFactorChallengeView` |
| Crear cuenta | `GET/POST /register` | `Fortify::registerView` |
| Verifica tu correo | `GET /email/verify`, `POST /email/verification-notification` | `Fortify::verifyEmailView` |
| ¿Olvidaste tu contraseña? | `GET/POST /forgot-password` | `Fortify::requestPasswordResetLinkView` |
| Nueva contraseña | `GET /reset-password/{token}`, `POST /reset-password` | `Fortify::resetPasswordView` |
| Confirma tu contraseña | `GET/POST /user/confirm-password` | `Fortify::confirmPasswordView` |
| Mi perfil · datos | `PUT /user/profile-information` | — |
| Mi perfil · contraseña | `PUT /user/password` | — |
| Mi perfil · 2FA | `POST/DELETE /user/two-factor-authentication`, `POST /user/confirmed-two-factor-authentication`, `GET /user/two-factor-qr-code`, `GET/POST /user/two-factor-recovery-codes` | — |

- `CreateNewUser`: añadir `document` (DNI/CE, 8–12), `phone`, `terms` (accepted), `marketing` (boolean).
- `User implements MustVerifyEmail`. Rutas de cuenta y reserva con middleware `verified`.
- Throttle de login (`limiters.login`) → pantalla 429 del portal.
- Tras verificar el correo → `/bienvenida` (registro de primera mascota, opcional).

## Rutas de aplicación (portal)

```
GET  /                         inicio
GET  /tienda                   catálogo (?categoria, ?q)
GET  /tienda/{producto:slug}   detalle
GET  /planes                   planes de salud
POST /planes/{plan}/suscripciones          auth, verified
GET  /checkout  POST /pedidos  invitado o auth
GET  /reservar  POST /citas    auth, verified
PATCH /citas/{cita}            reprogramar      DELETE /citas/{cita}  cancelar
GET  /teleconsulta/{cita}      sala de video
GET  /libro-de-reclamaciones   POST /reclamaciones   público
GET  /cuenta/{resumen|mascotas|citas|plan|pagos|pedidos|comprobantes|mensajes|perfil}
POST /mascotas  PUT /mascotas/{mascota}  DELETE /mascotas/{mascota}
POST /pagos/{factura}
```

Errores: vistas `errors/404`, `419`, `429`, `500` y página offline (service worker).

## Panel · módulos y permisos

Cada módulo del menú = permiso `ver-{modulo}`. Roles semilla: Administrador (todos), Veterinario, Recepción, Auxiliar (ver matriz en **Usuarios y roles**). Middleware `can:ver-{modulo}` por grupo de rutas `/admin/*`.

Módulos: dashboard, agenda, emergencias, reservas, pacientes, clientes, hospital, cirugias, laboratorio, certificados, mensajes, estetica, tienda, caja, facturacion, sunat, inventario, compras, gastos, reportes, sucursales, usuarios, auditoria, config.

## Modelos principales

`User` (cliente o personal) · `Mascota` (user_id, especie, raza, sexo, nacimiento, peso, microchip) · `Cita` (mascota_id, servicio_id, sucursal_id, veterinario_id, inicio, estado, canal, es_teleconsulta) · `Consulta` / `HistoriaClinica` · `Vacuna` (aplicada_en, refuerzo_en, lote) · `Receta` · `Hospitalizacion` · `Cirugia` (+ checklist) · `OrdenLaboratorio` / `Resultado` · `Producto` / `Lote` / `MovimientoStock` · `Pedido` / `PedidoItem` · `Comprobante` (serie, número, tipo, estado_sunat, xml, cdr) · `Pago` (método: efectivo, tarjeta, yape, plin, transferencia) · `Caja` / `MovimientoCaja` · `Plan` / `Suscripcion` · `Reclamacion` (número correlativo, tipo reclamo/queja, respuesta ≤ 15 días hábiles) · `Gasto` · `Sucursal` · `Activity` (auditoría, p. ej. spatie/laravel-activitylog).

## Correos

| Correo | Clase |
|---|---|
| Verificación | `Illuminate\Auth\Notifications\VerifyEmail` (personalizar con `VerifyEmail::toMailUsing`) |
| Restablecer contraseña | `ResetPassword::toMailUsing` |
| Cita confirmada | `App\Notifications\CitaConfirmada` (mail + WhatsApp) |
| Pedido confirmado | `App\Mail\PedidoConfirmado` (adjunta PDF y XML) |
| Recordatorio de vacuna | `App\Notifications\RecordatorioVacuna` (job diario, 7 días antes) |

## Integraciones pendientes (solo diseñadas)

SUNAT (OSE/PSE), WhatsApp Business API, pasarela de pagos (Niubiz/Izipay) y Yape/Plin, videollamada (p. ej. Daily/Twilio), firma digital de certificados, exportación PLE.
