@php /** @var \App\Models\Comprobante $c */ $e = config('clinica.empresa'); @endphp
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>{{ $c->folio() }}</title>@include('pdf._estilos')</head>
<body>
<table class="cab"><tr>
    <td><strong style="font-size:15px">{{ $e['nombre'] }}</strong><br><span class="muted">{{ $e['razon_social'] }} · {{ $e['direccion'] }}</span></td>
    <td class="caja" width="190"><strong>RUC {{ $e['ruc'] }}</strong><br>{{ mb_strtoupper($c->tipoLabel()) }} ELECTRÓNICA<br><span class="mono">{{ $c->folio() }}</span></td>
</tr></table>
<p><span class="muted">Cliente:</span> {{ $c->cliente_nombre }} · {{ $c->cliente_documento }}<br><span class="muted">Fecha de emisión:</span> {{ $c->created_at?->format('d/m/Y H:i') }}<br><span class="muted">Concepto:</span> {{ $c->concepto }}</p>
<table class="items">
    <tr><th>Descripción</th><th class="r">Cant.</th><th class="r">P. unit.</th><th class="r">Importe</th></tr>
    @foreach ($c->items as $i)
        <tr><td>{{ $i->descripcion }}</td><td class="r">{{ $i->cantidad }}</td><td class="r mono">@soles($i->precio_unitario)</td><td class="r mono">@soles($i->total)</td></tr>
    @endforeach
</table>
<table class="tot" style="width:240px;margin-left:auto;margin-top:12px">
    <tr><td class="muted">Op. gravada</td><td class="r mono">@soles($c->subtotal)</td></tr>
    <tr><td class="muted">IGV 18%</td><td class="r mono">@soles($c->igv)</td></tr>
    <tr><td><strong>Total</strong></td><td class="r mono"><strong>@soles($c->total)</strong></td></tr>
</table>
<p class="muted" style="margin-top:24px;font-size:10px">Representación impresa de la {{ mb_strtolower($c->tipoLabel()) }} electrónica. Estado SUNAT: {{ $c->estado_sunat->label() }}.</p>
</body></html>
