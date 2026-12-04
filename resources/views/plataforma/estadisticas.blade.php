@php
    use App\Servicios\Dinero;
    $ventas = $datos['ventas'];
    $contabilidad = $datos['contabilidad'];
    $inventario = $datos['inventario'];
    $ganancia = $datos['ganancia'];
    $tiendas = $datos['tiendas'];
    $enlace = fn (array $cambios) => route('plataforma.estadisticas', array_filter($cambios + ['periodo' => $datos['periodo']->value, 'ejemplo' => $conEjemplo ? 1 : null]));
@endphp
<x-layouts.plataforma titulo="Estadísticas">
    <x-encabezado-pagina antetitulo="Plataforma" titulo="Estadísticas"
        descripcion="Lo que venden todas las tiendas juntas. Solo sumas: el detalle de una tienda se ve entrando como soporte." />

    <div class="mt-6 flex flex-wrap items-center gap-2">
        <nav class="flex flex-wrap gap-2" aria-label="Periodo">
            @foreach ($periodos as $periodo)
                <a href="{{ $enlace(['periodo' => $periodo->value]) }}" @if ($periodo === $datos['periodo']) aria-current="page" @endif
                    class="rounded-full px-4 py-1.5 text-sm font-medium ring-1 transition {{ $periodo === $datos['periodo'] ? 'bg-marca-700 text-white ring-marca-700' : 'bg-white text-stone-700 ring-stone-200 hover:ring-marca-300' }}">
                    {{ $periodo->etiqueta() }}
                </a>
            @endforeach
        </nav>
        <a href="{{ $enlace(['ejemplo' => $conEjemplo ? null : 1]) }}" class="ml-auto inline-flex items-center gap-2 text-sm text-stone-600 hover:text-marca-700" role="switch" aria-checked="{{ $conEjemplo ? 'true' : 'false' }}">
            <span class="grid size-4 place-items-center rounded border {{ $conEjemplo ? 'border-marca-700 bg-marca-700 text-white' : 'border-stone-300 bg-white' }}">@if ($conEjemplo)<x-icono nombre="check" clase="size-3" />@endif</span>
            Sumar las tiendas de ejemplo
        </a>
    </div>
    <p class="mt-2 text-xs text-stone-500">
        {{ $tiendas['revisadas'] }} {{ $tiendas['revisadas'] === 1 ? 'tienda sumada' : 'tiendas sumadas' }}{{ $conEjemplo ? '' : ', sin las de ejemplo' }}; se actualiza cada diez minutos.
        Hora de Guatemala: del <x-fecha :valor="$datos['desde']" formato="j \d\e F \d\e Y" /> al <x-fecha :valor="$datos['hasta']" formato="j \d\e F \d\e Y" />
    </p>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-estadistica etiqueta="Ventas cobradas" :valor="Dinero::formatear($ventas['total'])" icono="grafica" detalle="Todas las tiendas, con envío" />
        <x-estadistica etiqueta="Pedidos" :valor="number_format($ventas['pedidos'])" icono="bolsa" tono="neutro" :detalle="number_format($ventas['unidades']).' unidades vendidas'" />
        <x-estadistica etiqueta="Ticket promedio" :valor="Dinero::formatear($ventas['ticket'])" icono="tarjeta" tono="acento" detalle="Por pedido, en toda la plataforma" />
        <x-estadistica etiqueta="Tiendas que vendieron" :valor="$tiendas['conVentas'].' de '.$tiendas['revisadas']" icono="tienda" tono="neutro" detalle="Con al menos un pedido cobrado" />
    </div>

    <section class="tarjeta mt-6 p-5">
        <h2 class="font-semibold text-stone-900">Ventas {{ $datos['periodo']->porMes() ? 'por mes' : 'por día' }}</h2>
        @if ($ventas['pedidos'] === 0)
            <p class="mt-2 text-sm text-stone-500">Todavía no hay ventas cobradas en este periodo.</p>
        @else
            <x-grafica-ventas :serie="$datos['serie']" :por-mes="$datos['periodo']->porMes()" />
        @endif
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="tarjeta p-5 text-sm">
            <h2 class="font-semibold text-stone-900">Ganancia de los comercios</h2>
            <p class="mt-1 text-xs text-stone-500">De lo vendido con costo registrado. {{ number_format($ganancia['renglonesSinCosto']) }} {{ $ganancia['renglonesSinCosto'] === 1 ? 'renglón vendido no tenía' : 'renglones vendidos no tenían' }} costo.</p>
            <dl class="mt-3 divide-y divide-stone-100">
                @foreach ([
                    ['Vendido con costo', Dinero::formatear($ganancia['ventas'])],
                    ['Costo de lo vendido', Dinero::formatear($ganancia['costo'])],
                    ['Ganancia', Dinero::formatear($ganancia['ganancia'])],
                    ['Margen', $ganancia['margen'] === null ? '—' : $ganancia['margen'].' %'],
                ] as [$concepto, $valor])
                    <div class="flex items-center justify-between gap-4 py-2"><dt class="text-stone-700">{{ $concepto }}</dt><dd class="font-medium text-stone-900 tabular-nums">{{ $valor }}</dd></div>
                @endforeach
            </dl>
        </section>

        <section class="tarjeta p-5 text-sm">
            <h2 class="font-semibold text-stone-900">Resumen contable</h2>
            <p class="mt-1 text-xs text-stone-500">Suma de lo que cada tienda certificó ante la SAT en el periodo.</p>
            <dl class="mt-3 divide-y divide-stone-100">
                @foreach ([
                    ['Devoluciones', $contabilidad['devoluciones'], $contabilidad['cantidadDevoluciones'].' aplicadas'],
                    ['Ventas netas', $contabilidad['neto'], null],
                    ['Facturado', $contabilidad['facturas']['total'], number_format($contabilidad['facturas']['cantidad']).' facturas'],
                    ['IVA del periodo', $contabilidad['ivaNeto'], 'Facturas menos notas de crédito'],
                    ['Comisión de la plataforma', $contabilidad['comision'], 'Informativa: hoy no se cobra'],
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
    <p class="mt-0.5 text-xs text-stone-500">Variantes activas de todas las tiendas sumadas.</p>
    <div class="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-estadistica etiqueta="Unidades en bodega" :valor="number_format($inventario['unidades'])" icono="cubo" :detalle="number_format($inventario['variantes']).' variantes'" />
        <x-estadistica etiqueta="A precio de venta" :valor="Dinero::formatear($inventario['valor'])" icono="grafica" tono="acento" />
        <x-estadistica etiqueta="A costo" :valor="Dinero::formatear($inventario['valorCosto'])" icono="etiqueta" tono="neutro" :detalle="number_format($inventario['sinCosto']).' variantes con existencias sin costo'" />
        <x-estadistica etiqueta="Agotadas" :valor="number_format($inventario['agotadas'])" icono="alerta" tono="neutro" :detalle="number_format($inventario['stockBajo']).' más con poco stock'" />
    </div>
</x-layouts.plataforma>
