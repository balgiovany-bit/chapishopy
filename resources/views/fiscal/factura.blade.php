{{-- Representación imprimible del DTE para dompdf: maquetada con tablas, sin recursos externos. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $documento->tipo_dte->etiqueta() }} {{ $documento->serieSat() }}-{{ $documento->numeroSat() }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #1c1917; }
        h1 { font-size: 15px; margin: 0 0 2px; }
        h2 { font-size: 11px; margin: 0 0 4px; text-transform: uppercase; letter-spacing: .5px; color: #57534e; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; padding: 4px 6px; }
        .caja { border: 1px solid #d6d3d1; border-radius: 4px; padding: 8px 10px; }
        .items th { background: #f5f5f4; border-bottom: 1px solid #d6d3d1; text-align: left; font-size: 9px; }
        .items td { border-bottom: 1px solid #e7e5e4; }
        .num, .items th.num { text-align: right; white-space: nowrap; }
        .totales td { padding: 3px 6px; }
        .gran-total td { font-size: 12px; font-weight: bold; border-top: 1px solid #1c1917; }
        .aviso { background: #fef3c7; border: 1px solid #f59e0b; color: #78350f; padding: 6px 10px; margin-bottom: 10px; font-weight: bold; text-align: center; }
        .pequeno { font-size: 8.5px; color: #57534e; }
        .mono { font-family: "DejaVu Sans Mono", monospace; }
    </style>
</head>
<body>
    @if ($simulado)
        <div class="aviso">Documento de demostración: certificación simulada, sin validez fiscal.</div>
    @endif

    <table>
        <tr>
            <td style="width: 60%; padding-left: 0;">
                <h1>{{ $emisor['comercial'] }}</h1>
                <div>{{ $emisor['nombre'] }}</div>
                <div>NIT {{ $emisor['nit'] }} · Establecimiento {{ $emisor['establecimiento'] }}</div>
                <div>{{ $emisor['direccion'] }}, {{ $emisor['municipio'] }}, {{ $emisor['departamento'] }}</div>
            </td>
            <td style="width: 40%; padding-right: 0;">
                <div class="caja">
                    <h2>{{ $documento->tipo_dte->etiqueta() }}</h2>
                    <div>Serie <strong>{{ $documento->serieSat() }}</strong> · Número <strong>{{ $documento->numeroSat() }}</strong></div>
                    <div class="pequeno">Autorización</div>
                    <div class="mono pequeno">{{ $documento->uuid_autorizacion }}</div>
                    <div class="pequeno">Emisión: {{ \Illuminate\Support\Carbon::parse($fechaEmision)->format('d/m/Y H:i') }}</div>
                </div>
            </td>
        </tr>
    </table>

    <table style="margin-top: 10px;">
        <tr>
            <td class="caja">
                <h2>Receptor</h2>
                <div>{{ $receptor['nombre'] }}</div>
                <div>NIT {{ $receptor['id'] }}</div>
            </td>
        </tr>
    </table>

    @if ($referencia)
        <table style="margin-top: 10px;">
            <tr>
                <td class="caja">
                    <h2>Documento que corrige</h2>
                    <div>Factura serie <strong>{{ $referencia['serie'] }}</strong> · número <strong>{{ $referencia['numero'] }}</strong> · emitida el {{ \Illuminate\Support\Carbon::parse($referencia['fecha'])->format('d/m/Y') }}</div>
                    <div class="mono pequeno">{{ $referencia['autorizacion'] }}</div>
                    <div>Motivo: {{ $referencia['motivo'] }}</div>
                </td>
            </tr>
        </table>
    @endif

    <table class="items" style="margin-top: 12px;">
        <thead>
            <tr>
                <th style="width: 8%;">Cant.</th>
                <th>Descripción</th>
                <th class="num">Precio unitario</th>
                <th class="num">Descuento</th>
                @if ($desglosaIva)<th class="num">IVA</th>@endif
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $item['cantidad'] }}</td>
                    <td>{{ $item['descripcion'] }}</td>
                    <td class="num"><x-dinero :monto="$item['precio_unitario']" /></td>
                    <td class="num"><x-dinero :monto="$item['descuento']" /></td>
                    @if ($desglosaIva)<td class="num"><x-dinero :monto="$item['iva']" /></td>@endif
                    <td class="num"><x-dinero :monto="$item['total']" /></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="margin-top: 10px;">
        <tr>
            <td style="width: 55%; padding-left: 0;">
                @foreach ($frases as $frase)
                    <div><strong>{{ $frase }}</strong></div>
                @endforeach
                @if ($desglosaIva)
                    <div class="pequeno" style="margin-top: 4px;">Precios con IVA incluido.</div>
                @endif
            </td>
            <td style="width: 45%; padding-right: 0;">
                <table class="totales">
                    @if ($desglosaIva)
                        <tr><td>Monto gravable</td><td class="num"><x-dinero :monto="bcsub($total, $totalIva, 2)" /></td></tr>
                        <tr><td>IVA</td><td class="num"><x-dinero :monto="$totalIva" /></td></tr>
                    @endif
                    <tr class="gran-total"><td>Total</td><td class="num"><x-dinero :monto="$total" /></td></tr>
                </table>
            </td>
        </tr>
    </table>

    <table style="margin-top: 18px;">
        <tr>
            <td style="width: 110px; padding-left: 0;"><img src="{{ $qr }}" width="100" height="100" alt="Código QR de verificación"></td>
            <td class="pequeno">
                <div>Certificador: {{ $certificador['nombre'] }} · NIT {{ $certificador['nit'] }}</div>
                <div>Fecha de certificación: {{ \Illuminate\Support\Carbon::parse($certificador['fecha'])->format('d/m/Y H:i:s') }}</div>
                <div>Pedido #{{ $documento->pedido->numero }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
