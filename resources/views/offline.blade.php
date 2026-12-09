{{-- Página sin conexión: autocontenida (sin Vite) para que el service worker la sirva desde caché. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sin conexión · Clínica Huellas</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 0 24px; background: #f6f5f2; color: #1f1d1a; font-family: Figtree, system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
        section { max-width: 520px; display: flex; flex-direction: column; align-items: center; gap: 14px; text-align: center; }
        .code { font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: 40px; font-weight: 500; letter-spacing: -.03em; color: #cfcac0; }
        h1 { margin: 0; font-size: 26px; font-weight: 700; letter-spacing: -.02em; }
        p { margin: 0; font-size: 15px; line-height: 1.6; color: #5c574f; }
        button { padding: 11px 16px; border: 0; border-radius: 9px; background: oklch(0.48 0.09 175); color: #fff; font: 600 14px Figtree, system-ui, sans-serif; cursor: pointer; }
        small { font-size: 13px; color: #8a857c; }
    </style>
</head>
<body>
<section>
    <span class="code">Sin conexión</span>
    <h1>No hay conexión a internet</h1>
    <p>Revisa tu wifi o datos móviles. Tus datos no se perdieron; al reconectar podrás continuar donde te quedaste.</p>
    <button type="button" onclick="location.reload()">Reintentar</button>
    <small>¿Una emergencia? Llama al {{ config('clinica.empresa.emergencias') }}.</small>
</section>
</body>
</html>
