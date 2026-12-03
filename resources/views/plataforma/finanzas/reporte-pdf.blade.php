{{-- Reporte mensual de finanzas para dompdf: tablas, sin recursos externos. --}}
@use('App\Servicios\Dinero')
@php
    $nombreMes = ucfirst($resumen['mes']->translatedFormat('F Y'));
    $maximo = max(0.01, ...array_map(fn ($m) => max((float) $m['cobrado'], (float) $m['gastos']), $serie));
    $ancho = fn (string $monto) => round((float) $monto / $maximo * 100, 1);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Finanzas de {{ config('app.name') }} — {{ $nombreMes }}</title>
    <style>
        @page { margin: 30px 36px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #191919; }
        h1 { font-size: 16px; margin: 0; }
        h2 { font-size: 11px; margin: 18px 0 6px; text-transform: uppercase; letter-spacing: .5px; color: #57534e; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; padding: 4px 6px; text-align: left; }
        .tabla th { background: #f5f5f4; border-bottom: 1px solid #d6d3d1; font-size: 9px; }
        .tabla td { border-bottom: 1px solid #e7e5e4; }
        .num { text-align: right; white-space: nowrap; }
        .kpi td { border: 1px solid #d6d3d1; padding: 8px 10px; width: 25%; }
        .kpi .valor { font-size: 14px; font-weight: bold; margin-top: 2px; }
        .pequeno { font-size: 8.5px; color: #666666; }
        .rojo { color: #b91c1c; }
        .barra { height: 7px; border-radius: 2px; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td style="padding-left: 0;">
                <h1>{{ config('app.name') }} · Finanzas de la plataforma</h1>
                <div>{{ $nombreMes }} · montos en quetzales</div>
            </td>
            <td class="num pequeno" style="padding-right: 0;">Generado el {{ $generado->copy()->timezone(config('app.zona_horaria_visual'))->translatedFormat('j \d\e F \d\e Y, H:i') }}<br>Uso interno de la dirección</td>
        </tr>
    </table>

    <table class="kpi" style="margin-top: 14px;">
        <tr>
            <td><div class="pequeno">Cobrado en el mes</div><div class="valor">{{ Dinero::formatear($resumen['cobrado']) }}</div><div class="pequeno">{{ $resumen['cobros'] }} {{ $resumen['cobros'] === 1 ? 'cobro' : 'cobros' }}</div></td>
            <td><div class="pequeno">Gastos del mes</div><div class="valor">{{ Dinero::formatear($resumen['gastos']) }}</div><div class="pequeno">Anuales a su doceava parte</div></td>
            <td><div class="pequeno">Balance del mes</div><div class="valor {{ bccomp($resumen['balance'], '0', 2) < 0 ? 'rojo' : '' }}">{{ Dinero::formatear($resumen['balance']) }}</div><div class="pequeno">Cobrado menos gastos</div></td>
            <td><div class="pequeno">Ingreso proyectado al mes</div><div class="valor">{{ Dinero::formatear($proyeccion['ingreso_mensual']) }}</div><div class="pequeno">{{ $proyeccion['tiendas_pagando'] }} pagando · {{ $proyeccion['tiendas_en_prueba'] }} en prueba</div></td>
        </tr>
    </table>

    <h2>Proyección con las suscripciones de hoy</h2>
    <table class="tabla">
        <tr><td>Debería entrar cada mes</td><td class="num">{{ Dinero::formatear($proyeccion['ingreso_mensual']) }}</td></tr>
        <tr><td>Gastos que se repiten cada mes</td><td class="num">{{ Dinero::formatear($proyeccion['gastos_mensuales']) }}</td></tr>
        <tr><td><strong>Margen mensual</strong></td><td class="num {{ bccomp($proyeccion['margen'], '0', 2) < 0 ? 'rojo' : '' }}"><strong>{{ Dinero::formatear($proyeccion['margen']) }}</strong></td></tr>
        @if ($proyeccion['tiendas_para_equilibrio'] > 0)
            <tr><td colspan="2" class="pequeno">Para cubrir los gastos hacen falta {{ $proyeccion['tiendas_para_equilibrio'] }} tiendas más pagando, al precio promedio de hoy.</td></tr>
        @endif
        <tr><td colspan="2" class="pequeno">Comisión por ventas generada en el mes: {{ Dinero::formatear($comisiones) }} (informativa, no se cobra; no entra al balance).</td></tr>
    </table>

    <h2>Últimos seis meses</h2>
    <table class="tabla">
        <thead><tr><th style="width: 18%;">Mes</th><th class="num" style="width: 14%;">Cobrado</th><th class="num" style="width: 14%;">Gastos</th><th class="num" style="width: 14%;">Balance</th><th>Cobrado <span style="color:#257de0;">■</span> · Gastos <span style="color:#f47230;">■</span></th></tr></thead>
        <tbody>
            @foreach ($serie as $mes)
                <tr>
                    <td>{{ ucfirst($mes['mes']->translatedFormat('F Y')) }}</td>
                    <td class="num">{{ Dinero::formatear($mes['cobrado']) }}</td>
                    <td class="num">{{ Dinero::formatear($mes['gastos']) }}</td>
                    <td class="num {{ bccomp($mes['balance'], '0', 2) < 0 ? 'rojo' : '' }}">{{ Dinero::formatear($mes['balance']) }}</td>
                    <td>
                        <div class="barra" style="background:#257de0; width: {{ $ancho($mes['cobrado']) }}%;"></div>
                        <div class="barra" style="background:#f47230; width: {{ $ancho($mes['gastos']) }}%; margin-top: 2px;"></div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Tiendas por plan</h2>
    <table class="tabla">
        <thead><tr><th>Plan</th><th class="num">Precio mensual</th><th class="num">Pagando</th><th class="num">En prueba</th><th class="num">Ingreso mensual</th></tr></thead>
        <tbody>
            @forelse ($proyeccion['por_plan'] as $fila)
                <tr>
                    <td>{{ $fila['plan']->nombre }}</td>
                    <td class="num">{{ Dinero::formatear((string) $fila['plan']->precio_mensual) }}</td>
                    <td class="num">{{ $fila['tiendas'] }}</td>
                    <td class="num">{{ $fila['en_prueba'] }}</td>
                    <td class="num">{{ Dinero::formatear($fila['ingreso']) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="pequeno">Sin suscripciones.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Cobros del mes</h2>
    <table class="tabla">
        <thead><tr><th>Fecha</th><th>Tienda</th><th>Plan</th><th>Método</th><th>Referencia</th><th class="num">Monto</th></tr></thead>
        <tbody>
            @forelse ($cobros as $cobro)
                <tr>
                    <td>{{ $cobro->cobrado_el->format('d/m/Y') }}</td>
                    <td>{{ $cobro->tienda?->nombre }}</td>
                    <td>{{ $cobro->plan?->nombre ?? '—' }}</td>
                    <td>{{ $cobro->metodo->etiqueta() }}</td>
                    <td>{{ $cobro->referencia ?? '—' }}</td>
                    <td class="num">{{ Dinero::formatear((string) $cobro->monto) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="pequeno">No se registraron cobros en el mes.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Gastos del mes</h2>
    <table class="tabla">
        <thead><tr><th>Concepto</th><th>Categoría</th><th>Se paga</th><th class="num">Monto original</th><th class="num">Pesa en el mes</th></tr></thead>
        <tbody>
            @forelse ($gastos as $fila)
                @php $gasto = $fila['gasto']; @endphp
                <tr>
                    <td>{{ $gasto->concepto }}@if ($gasto->proveedor) <span class="pequeno">· {{ $gasto->proveedor }}</span>@endif</td>
                    <td>{{ $gasto->categoria->etiqueta() }}</td>
                    <td>{{ $gasto->periodicidad->corta() }}</td>
                    <td class="num">{{ Dinero::formatear((string) $gasto->monto, $gasto->enDolares() ? 'US$' : 'Q') }}@if ($gasto->enDolares()) <span class="pequeno">× {{ rtrim(rtrim((string) $gasto->tipo_cambio, '0'), '.') }}</span>@endif</td>
                    <td class="num">{{ Dinero::formatear($fila['peso']) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="pequeno">Sin gastos en el mes.</td></tr>
            @endforelse
            <tr><td colspan="4"><strong>Total</strong></td><td class="num"><strong>{{ Dinero::formatear($resumen['gastos']) }}</strong></td></tr>
        </tbody>
    </table>
</body>
</html>
