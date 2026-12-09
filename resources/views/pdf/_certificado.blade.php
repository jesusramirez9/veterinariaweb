{{-- Documento de certificado (vista previa del panel y PDF). Variables: $tipo, $m (Mascota con user), $codigo, $cert, $firmante --}}
@php $e = config('clinica.empresa'); $fecha = $cert?->firmado_at ?? now(); @endphp
<div style="border:1px solid #e6e3dc;border-radius:6px;padding:36px 40px;background:#fdfcfa;color:#1f1d1a">
    <table style="width:100%;border-bottom:2px solid #1f1d1a;padding-bottom:14px;margin-bottom:18px"><tr>
        <td><div style="font-weight:700;font-size:16px">{{ $e['nombre'] }}</div><div style="font-size:12px;color:#6b665e">RUC {{ $e['ruc'] }} · Av. Arequipa 1450, Lince</div></td>
        <td style="text-align:right;vertical-align:top;font-family:'JetBrains Mono',DejaVu Sans Mono,monospace;font-size:12px">{{ $codigo }}</td>
    </tr></table>
    <div style="font-size:20px;font-weight:600;text-align:center;letter-spacing:.02em;margin-bottom:18px">{{ mb_strtoupper($tipo->label()) }}</div>
    <table style="width:100%;font-size:14px;margin-bottom:18px">
        @foreach (array_chunk([
            ['Paciente', $m->nombre.' · '.$m->especie], ['Raza', $m->raza ?? '—'], ['Microchip', $m->microchip ?? '—'],
            ['Propietario', $m->user->name.($m->user->document ? ' · DNI '.$m->user->document : '')], ['Fecha', $fecha->translatedFormat('d M Y')], ['Peso', $m->peso_kg ? rtrim(rtrim(number_format((float) $m->peso_kg, 2), '0'), '.').' kg' : '—'],
        ], 3) as $fila)
            <tr>@foreach ($fila as [$k, $v])<td style="padding:0 12px 12px 0;vertical-align:top"><div style="font-size:11px;color:#8a857c;text-transform:uppercase;letter-spacing:.05em">{{ $k }}</div><div>{{ $v }}</div></td>@endforeach</tr>
        @endforeach
    </table>
    <p style="margin:0;font-size:14px;line-height:1.6">{{ $tipo->cuerpo() }}</p>
    <table style="width:100%;margin-top:28px"><tr><td></td><td style="width:240px;text-align:center">
        <div style="font-size:13px;color:oklch(0.42 0.09 175);color:#2f6b62;height:20px">{{ $cert?->firmado_at ? 'Firmado digitalmente · '.$cert->firmado_at->translatedFormat('d M Y') : '' }}</div>
        <div style="border-top:1px solid #1f1d1a;padding-top:4px;font-size:13px">{{ $firmante?->name }}@if ($firmante?->cmvp) · CMVP {{ $firmante->cmvp }}@endif</div>
    </td></tr></table>
</div>
