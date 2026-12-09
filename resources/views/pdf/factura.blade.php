@php /** @var \App\Models\Factura $f */ $e = config('clinica.empresa'); @endphp
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>{{ $f->codigo }}</title>@include('pdf._estilos')</head>
<body>
<table class="cab"><tr>
    <td><strong style="font-size:15px">{{ $e['nombre'] }}</strong><br><span class="muted">RUC {{ $e['ruc'] }} · {{ $e['direccion'] }}</span></td>
    <td class="r"><span class="mono" style="font-size:14px">{{ $f->codigo }}</span><br><span class="muted">{{ $f->emitida_en->translatedFormat('d M Y') }}</span></td>
</tr></table>
<p>{{ $f->user->name }} · {{ $f->mascota?->nombre }}<br><span class="muted">Vence: {{ $f->vence_en->translatedFormat('d M Y') }} · Estado: {{ $f->estado()[0] }}</span></p>
<table class="items">
    <tr><th>Detalle</th><th class="r">Importe</th></tr>
    @foreach ($f->items as $i)
        <tr><td>{{ $i->descripcion }}</td><td class="r mono">@soles($i->monto)</td></tr>
    @endforeach
</table>
<table class="tot" style="width:240px;margin-left:auto;margin-top:12px">
    <tr><td class="muted">Subtotal</td><td class="r mono">@soles($f->subtotal)</td></tr>
    <tr><td class="muted">IGV 18%</td><td class="r mono">@soles($f->igv)</td></tr>
    <tr><td><strong>Total</strong></td><td class="r mono"><strong>@soles($f->total)</strong></td></tr>
</table>
</body></html>
