{{--
    Plantilla de correo transaccional (Correos.dc.html). 600 px, estilos en línea y colores en hex
    porque los clientes de correo no soportan oklch.
    Variables: $title, $intro, $rows (lista [clave, valor]), $cta, $url, $note, $footer
--}}
@php $e = config('clinica.empresa'); $rows ??= []; @endphp
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title }}</title></head>
<body style="margin:0;padding:0;background:#f6f5f2;font-family:Figtree,'Segoe UI',Helvetica,Arial,sans-serif;color:#1f1d1a">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f5f2;padding:28px 12px">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px">
    <tr><td style="padding:0 4px 16px">
        <table role="presentation" cellpadding="0" cellspacing="0"><tr>
            <td style="width:28px;height:28px;border-radius:8px;background:#4fa596;text-align:center;font-weight:700;color:#10201d;font-size:14px">V</td>
            <td style="padding-left:10px;font-weight:600;font-size:15px">Clínica Huellas</td>
        </tr></table>
    </td></tr>
    <tr><td style="background:#ffffff;border:1px solid #e6e3dc;border-radius:12px;padding:32px">
        <h1 style="margin:0 0 16px;font-size:22px;font-weight:700;letter-spacing:-.01em;line-height:1.25">{{ $title }}</h1>
        <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#3d3a35">{{ $intro }}</p>
        @if (count($rows))
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f5f1;border-radius:10px;padding:6px 16px;margin:0 0 16px">
                @foreach ($rows as [$k, $v])
                    <tr>
                        <td style="padding:9px 0;border-bottom:1px solid #ebe8e2;font-size:14px;color:#6b665e">{{ $k }}</td>
                        <td style="padding:9px 0;border-bottom:1px solid #ebe8e2;font-size:14px;font-weight:500;text-align:right">{{ $v }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
        <a href="{{ $url }}" style="display:inline-block;padding:13px 22px;border-radius:9px;background:#23766b;color:#ffffff;font-size:15px;font-weight:600;text-decoration:none">{{ $cta }}</a>
        <p style="margin:16px 0 0;font-size:13px;line-height:1.55;color:#6b665e">{{ $note }}</p>
    </td></tr>
    <tr><td style="padding:16px 8px 0;font-size:12px;line-height:1.6;color:#8a857c">
        {{ $e['razon_social'] }} · RUC {{ $e['ruc'] }} · {{ $e['direccion'] }}<br>
        Emergencias 24 h: {{ $e['emergencias'] }} · WhatsApp: {{ $e['whatsapp'] }}<br>
        {{ $footer ?? 'Recibes este correo porque tienes una cuenta en Clínica Huellas. Gestiona tus notificaciones desde Mi perfil.' }}
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
