@php
    use App\Servicios\Dinero;
    $ventas = $datos['ventas'];
    $contabilidad = $datos['contabilidad'];
    $inventario = $datos['inventario'];
    $ganancia = $datos['ganancia'];
    $serie = $datos['serie'];
@endphp
<x-layouts.panel titulo="Estadísticas">
    <x-encabezado-pagina antetitulo="Su tienda en números" titulo="Estadísticas"
        descripcion="Ventas cobradas, lo más vendido, el resumen para su contador y lo que tiene en bodega.">
        @if ($tiendaActiva && auth()->user()->can('exportar', $tiendaActiva))
            <x-slot:acciones>
                <x-boton variante="secundario" icono="descargar" :href="route('panel.exportar.contabilidad', ['periodo' => $datos['periodo']->value])">Resumen para el contador (Excel)</x-boton>
            </x-slot:acciones>
        @endif
    </x-encabezado-pagina>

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
            <x-grafica-ventas :serie="$serie" :por-mes="$datos['periodo']->porMes()" />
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
