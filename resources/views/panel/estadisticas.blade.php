@php
    use App\Servicios\Dinero;
    $ventas = $datos['ventas'];
    $contabilidad = $datos['contabilidad'];
    $inventario = $datos['inventario'];
    $ganancia = $datos['ganancia'];
    $serie = $datos['serie'];
    $cantidad = count($serie);
    // Etiquetas del eje: unas siete, para que no se encimen.
    $cada = max(1, (int) ceil($cantidad / 7));
@endphp
<x-layouts.panel titulo="Estadísticas">
    <x-encabezado-pagina antetitulo="Su tienda en números" titulo="Estadísticas"
        descripcion="Ventas cobradas, lo más vendido, el resumen para su contador y lo que tiene en bodega." />

    <nav class="mt-6 flex flex-wrap gap-2" aria-label="Periodo">
        @foreach ($periodos as $periodo)
            <a href="{{ route('panel.estadisticas', ['periodo' => $periodo->value]) }}" @if ($periodo === $datos['periodo']) aria-current="page" @endif
                class="rounded-full px-4 py-1.5 text-sm font-medium ring-1 transition {{ $periodo === $datos['periodo'] ? 'bg-marca-700 text-white ring-marca-700' : 'bg-white text-stone-700 ring-stone-200 hover:ring-marca-300' }}">
                {{ $periodo->etiqueta() }}
            </a>
        @endforeach
    </nav>
    <p class="mt-2 text-xs text-stone-500">Hora de Guatemala: del <x-fecha :valor="$datos['desde']" formato="j \d\e F \d\e Y" /> al <x-fecha :valor="$datos['hasta']" formato="j \d\e F \d\e Y" /></p>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-estadistica etiqueta="Ventas cobradas" :valor="Dinero::formatear($ventas['total'])" icono="grafica" detalle="Con envío; sin los contra entrega por cobrar" />
        <x-estadistica etiqueta="Pedidos" :valor="(string) $ventas['pedidos']" icono="bolsa" tono="neutro" :detalle="$ventas['unidades'].' '.($ventas['unidades'] === 1 ? 'unidad vendida' : 'unidades vendidas')" />
        <x-estadistica etiqueta="Ticket promedio" :valor="Dinero::formatear($ventas['ticket'])" icono="tarjeta" tono="acento" detalle="Lo que deja, en promedio, cada pedido" />
        <x-estadistica etiqueta="Descuentos dados" :valor="Dinero::formatear($ventas['descuentos'])" icono="etiqueta" tono="neutro" :detalle="'Envíos cobrados: '.Dinero::formatear($ventas['envios'])" />
    </div>

    <section class="tarjeta mt-6 p-5">
        <h2 class="font-semibold text-stone-900">Ventas {{ $datos['periodo']->porMes() ? 'por mes' : 'por día' }}</h2>
        @if ($ventas['pedidos'] === 0)
            <p class="mt-2 text-sm text-stone-500">Todavía no hay ventas cobradas en este periodo.</p>
        @else
            {{-- SVG: las alturas son atributos, no estilos en línea (la CSP no los permite). --}}
            <svg class="mt-4 h-48 w-full" viewBox="0 0 {{ $cantidad * 10 }} 100" preserveAspectRatio="none" role="img" aria-label="Ventas {{ $datos['periodo']->porMes() ? 'por mes' : 'por día' }}; el detalle está en la tabla de abajo">
                <line x1="0" y1="100" x2="{{ $cantidad * 10 }}" y2="100" class="stroke-stone-300" stroke-width="0.6" vector-effect="non-scaling-stroke" />
                @foreach ($serie as $i => $punto)
                    @php($alto = $punto['proporcion'] === 0 && $punto['pedidos'] > 0 ? 1 : $punto['proporcion'])
                    <rect x="{{ $i * 10 + 1 }}" y="{{ 100 - $alto }}" width="8" height="{{ $alto }}" class="fill-marca-600 transition hover:fill-marca-800">
                        <title>{{ $punto['detalle'] }}: {{ Dinero::formatear($punto['monto']) }} ({{ $punto['pedidos'] }} {{ $punto['pedidos'] === 1 ? 'pedido' : 'pedidos' }})</title>
                    </rect>
                    {{-- Zona sensible de toda la columna, para que el detalle salga aunque la barra sea baja. --}}
                    <rect x="{{ $i * 10 }}" y="0" width="10" height="100" fill="transparent">
                        <title>{{ $punto['detalle'] }}: {{ Dinero::formatear($punto['monto']) }} ({{ $punto['pedidos'] }} {{ $punto['pedidos'] === 1 ? 'pedido' : 'pedidos' }})</title>
                    </rect>
                @endforeach
            </svg>
            <div class="mt-1 flex text-[11px] text-stone-500 tabular-nums" aria-hidden="true">
                @foreach ($serie as $i => $punto)
                    <span class="flex-1 text-center">{{ $i % $cada === 0 || $i === $cantidad - 1 ? $punto['etiqueta'] : '' }}</span>
                @endforeach
            </div>
            <details class="mt-3 text-sm">
                <summary class="cursor-pointer text-marca-700 hover:underline">Ver como tabla</summary>
                <div class="mt-2 max-h-72 overflow-y-auto">
                    <table class="w-full text-left">
                        <thead class="text-xs text-stone-500"><tr><th class="py-1 font-medium">{{ $datos['periodo']->porMes() ? 'Mes' : 'Día' }}</th><th class="py-1 text-right font-medium">Pedidos</th><th class="py-1 text-right font-medium">Ventas</th></tr></thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($serie as $punto)
                                <tr><td class="py-1 text-stone-700">{{ $punto['detalle'] }}</td><td class="py-1 text-right tabular-nums">{{ $punto['pedidos'] }}</td><td class="py-1 text-right tabular-nums">{{ Dinero::formatear($punto['monto']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endif
    </section>

    <h2 class="mt-8 font-semibold text-stone-900">Ganancia</h2>
    <p class="mt-0.5 text-xs text-stone-500">
        De lo vendido que tenía costo registrado, con el costo del día de la venta. Antes de descuentos de cupón y devoluciones.
        @if ($ganancia['renglonesSinCosto'] > 0)
            <span class="font-medium text-acento-700">{{ $ganancia['renglonesSinCosto'] }} {{ $ganancia['renglonesSinCosto'] === 1 ? 'renglón vendido no tenía' : 'renglones vendidos no tenían' }} costo y no cuentan.</span>
        @endif
        El costo se registra en cada producto, en la tabla de variantes.
    </p>
    <div class="mt-3 grid gap-4 sm:grid-cols-3">
        <x-estadistica etiqueta="Ganancia" :valor="Dinero::formatear($ganancia['ganancia'])" icono="grafica" :tono="bccomp($ganancia['ganancia'], '0', 2) < 0 ? 'peligro' : 'marca'"
            :detalle="$ganancia['margen'] === null ? 'Sin ventas con costo registrado' : 'Margen de '.$ganancia['margen'].' %'" />
        <x-estadistica etiqueta="Vendido con costo" :valor="Dinero::formatear($ganancia['ventas'])" icono="bolsa" tono="neutro" detalle="Lo que pagaron por esos productos" />
        <x-estadistica etiqueta="Costo de lo vendido" :valor="Dinero::formatear($ganancia['costo'])" icono="etiqueta" tono="neutro" detalle="Lo que a usted le costaron" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="tarjeta p-5 text-sm">
            <h2 class="font-semibold text-stone-900">Lo más vendido</h2>
            @if ($datos['productos'] === [])
                <p class="mt-2 text-stone-500">Sin ventas en este periodo.</p>
            @else
                <table class="mt-3 w-full text-left">
                    <thead class="text-xs text-stone-500"><tr><th class="pb-2 font-medium">Producto</th><th class="pb-2 pl-3 text-right font-medium">Unidades</th><th class="pb-2 pl-4 text-right font-medium">Vendido</th></tr></thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($datos['productos'] as $producto)
                            <tr>
                                <td class="py-2 pr-3 text-stone-800">{{ $producto['nombre'] }}</td>
                                <td class="py-2 pl-3 text-right tabular-nums">{{ $producto['unidades'] }}</td>
                                <td class="py-2 pl-4 text-right whitespace-nowrap tabular-nums">{{ Dinero::formatear($producto['monto']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section class="tarjeta p-5 text-sm">
            <h2 class="font-semibold text-stone-900">Resumen contable</h2>
            <p class="mt-1 text-xs text-stone-500">Una guía para su contador, no una declaración. Las facturas cuentan por su fecha de certificación.</p>
            <dl class="mt-3 divide-y divide-stone-100">
                @foreach ([
                    ['Ventas cobradas', $contabilidad['bruto'], null],
                    ['Devoluciones', $contabilidad['devoluciones'], $contabilidad['cantidadDevoluciones'].' aplicadas en el periodo'],
                    ['Ventas netas', $contabilidad['neto'], null],
                    ['Facturado', $contabilidad['facturas']['total'], $contabilidad['facturas']['cantidad'].' '.($contabilidad['facturas']['cantidad'] === 1 ? 'factura' : 'facturas').' · base '.Dinero::formatear($contabilidad['facturas']['gravable'])],
                    ['IVA de las facturas', $contabilidad['facturas']['iva'], null],
                    ['IVA de las notas de crédito', $contabilidad['notas']['iva'], $contabilidad['notas']['cantidad'].' '.($contabilidad['notas']['cantidad'] === 1 ? 'nota' : 'notas').' por '.Dinero::formatear($contabilidad['notas']['total'])],
                    ['IVA del periodo', $contabilidad['ivaNeto'], 'Facturas menos notas de crédito'],
                    ['Comisión de la plataforma', $contabilidad['comision'], null],
                ] as [$concepto, $monto, $nota])
                    <div class="flex items-start justify-between gap-4 py-2">
                        <dt class="text-stone-700">{{ $concepto }}@if ($nota)<span class="block text-xs text-stone-500">{{ $nota }}</span>@endif</dt>
                        <dd class="shrink-0 font-medium text-stone-900 tabular-nums">{{ Dinero::formatear($monto) }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    </div>

    <h2 class="mt-8 font-semibold text-stone-900">Inventario de hoy</h2>
    <p class="mt-0.5 text-xs text-stone-500">Variantes activas de todos sus productos, publicados o no.</p>
    <div class="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-estadistica etiqueta="Unidades en bodega" :valor="number_format($inventario['unidades'])" icono="cubo" :detalle="$inventario['variantes'].' '.($inventario['variantes'] === 1 ? 'variante' : 'variantes')" />
        <x-estadistica etiqueta="A precio de venta" :valor="Dinero::formatear($inventario['valor'])" icono="grafica" tono="acento" detalle="Si vendiera todo a su precio actual" />
        <x-estadistica etiqueta="A costo" :valor="Dinero::formatear($inventario['valorCosto'])" icono="etiqueta" tono="neutro"
            :detalle="$inventario['sinCosto'] > 0 ? $inventario['sinCosto'].' '.($inventario['sinCosto'] === 1 ? 'variante con existencias no tiene' : 'variantes con existencias no tienen').' costo' : 'Lo que le costó lo que tiene'" />
        <x-estadistica etiqueta="Agotadas" :valor="(string) $inventario['agotadas']" icono="alerta" :tono="$inventario['agotadas'] > 0 ? 'peligro' : 'neutro'"
            :detalle="$inventario['stockBajo'].' más con poco stock'" />
    </div>
</x-layouts.panel>
