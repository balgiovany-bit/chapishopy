@use('App\Servicios\Dinero')
@php
    $nombreMes = $mes->translatedFormat('F Y');
    $negativo = bccomp($resumen['balance'], '0', 2) < 0;
    $margenNegativo = bccomp($proyeccion['margen'], '0', 2) < 0;
    $maxTiendas = max(1, (int) $proyeccion['por_plan']->max(fn ($f) => $f['tiendas'] + $f['en_prueba']));
    $maxCategoria = $resumen['por_categoria']->first()['monto'] ?? '0';
@endphp
<x-layouts.plataforma titulo="Finanzas">
    <x-encabezado-pagina antetitulo="Plataforma" titulo="Finanzas"
        descripcion="Lo que cobra la plataforma contra lo que paga, en quetzales. Los gastos en dólares se convierten con el tipo de cambio con que se registraron.">
        <x-slot:acciones>
            <form method="GET" action="{{ route('plataforma.finanzas.index') }}" class="flex items-center gap-2">
                <label for="campo-mes" class="sr-only">Mes</label>
                <input id="campo-mes" type="month" name="mes" value="{{ $mes->format('Y-m') }}" class="entrada w-auto py-2" data-enviar-al-cambiar>
                <noscript><x-boton variante="secundario" chico>Ver</x-boton></noscript>
            </form>
            <x-boton :href="route('plataforma.finanzas.reporte', ['mes' => $mes->format('Y-m')])" variante="secundario" icono="documento">Reporte en PDF</x-boton>
        </x-slot:acciones>
    </x-encabezado-pagina>

    @include('plataforma.finanzas._navegacion')

    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-estadistica :etiqueta="'Cobrado en '.$nombreMes" :valor="Dinero::formatear($resumen['cobrado'])" icono="tarjeta"
            :detalle="$resumen['cobros'] === 1 ? '1 cobro registrado' : $resumen['cobros'].' cobros registrados'" />
        <x-estadistica :etiqueta="'Gastos de '.$nombreMes" :valor="Dinero::formatear($resumen['gastos'])" icono="documento" tono="neutro"
            detalle="Anuales a su doceava parte; únicos en su mes" />
        <x-estadistica etiqueta="Balance del mes" :valor="Dinero::formatear($resumen['balance'])" icono="grafica" :tono="$negativo ? 'peligro' : 'acento'"
            :detalle="$negativo ? 'Se pagó más de lo que entró' : 'Entró más de lo que se pagó'" />
        <x-estadistica etiqueta="Ingreso proyectado al mes" :valor="Dinero::formatear($proyeccion['ingreso_mensual'])" icono="destellos" tono="neutro"
            :detalle="$proyeccion['tiendas_pagando'].' pagando · '.$proyeccion['tiendas_en_prueba'].' en prueba'" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_22rem] xl:items-start">
        <section class="tarjeta p-6">
            <h2 class="text-base font-semibold text-stone-900">Cobrado contra gastos</h2>
            <p class="mt-0.5 text-xs text-stone-500">Últimos seis meses, en quetzales. Pase el cursor sobre un mes para ver el detalle.</p>
            <x-plataforma.grafica-balance :serie="$serie" class="mt-4" />
        </section>

        <section class="tarjeta p-6">
            <h2 class="text-base font-semibold text-stone-900">Proyección mensual</h2>
            <p class="mt-0.5 text-xs text-stone-500">Con las suscripciones de pago activas de hoy, sin las tiendas de demostración.</p>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-stone-600">Debería entrar</dt><dd class="font-semibold text-stone-900"><x-dinero :monto="$proyeccion['ingreso_mensual']" /></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-stone-600">Gastos que se repiten</dt><dd class="font-semibold text-stone-900"><x-dinero :monto="$proyeccion['gastos_mensuales']" /></dd></div>
                <div class="flex justify-between gap-3 border-t border-stone-100 pt-3">
                    <dt class="font-semibold text-stone-900">Margen</dt>
                    <dd @class(['font-bold', 'text-red-700' => $margenNegativo, 'text-emerald-700' => ! $margenNegativo])><x-dinero :monto="$proyeccion['margen']" /></dd>
                </div>
            </dl>
            @if ($proyeccion['tiendas_para_equilibrio'] > 0)
                <x-alerta tipo="aviso" class="mt-4">
                    Para cubrir los gastos hacen falta {{ $proyeccion['tiendas_para_equilibrio'] }} {{ $proyeccion['tiendas_para_equilibrio'] === 1 ? 'tienda más' : 'tiendas más' }} pagando, al precio promedio de hoy.
                </x-alerta>
            @endif
            <p class="mt-4 rounded-lg bg-stone-50 px-3 py-2.5 text-xs text-stone-600">
                Comisión por ventas generada en {{ $nombreMes }}: <strong class="text-stone-900"><x-dinero :monto="$comisiones" /></strong>.
                Es informativa: hoy no se cobra, así que no entra al balance.
            </p>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="tarjeta p-6">
            <h2 class="text-base font-semibold text-stone-900">Tiendas por plan</h2>
            <p class="mt-0.5 text-xs text-stone-500">Suscripción vigente de cada tienda. Las de prueba aún no pagan.</p>
            <ul class="mt-4 space-y-3">
                @forelse ($proyeccion['por_plan'] as $fila)
                    <li>
                        <div class="flex items-baseline justify-between gap-3 text-sm">
                            <span class="font-medium text-stone-900">{{ $fila['plan']->nombre }} <span class="text-xs font-normal text-stone-500">· <x-dinero :monto="$fila['plan']->precio_mensual" /> al mes</span></span>
                            <span class="text-xs text-stone-600 tabular-nums">{{ $fila['tiendas'] }} pagando @if ($fila['en_prueba']) · {{ $fila['en_prueba'] }} en prueba @endif</span>
                        </div>
                        <div class="mt-1.5 flex h-2.5 gap-0.5 overflow-hidden rounded bg-stone-100">
                            <span class="rounded-r" style="background:#257de0; width: {{ round($fila['tiendas'] / $maxTiendas * 100, 1) }}%"></span>
                            <span class="rounded-r" style="background:#9ec5f2; width: {{ round($fila['en_prueba'] / $maxTiendas * 100, 1) }}%"></span>
                        </div>
                    </li>
                @empty
                    <li><x-estado-vacio icono="capas" titulo="Aún no hay tiendas con suscripción" /></li>
                @endforelse
            </ul>
            @if ($proyeccion['por_plan']->isNotEmpty())
                <p class="mt-4 flex gap-4 text-xs text-stone-600">
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm" style="background:#257de0"></span>Pagando</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm" style="background:#9ec5f2"></span>En prueba</span>
                </p>
            @endif
        </section>

        <section class="tarjeta p-6">
            <h2 class="text-base font-semibold text-stone-900">En qué se fue el dinero en {{ $nombreMes }}</h2>
            <p class="mt-0.5 text-xs text-stone-500">Gastos del mes por categoría, de mayor a menor.</p>
            <ul class="mt-4 space-y-3">
                @forelse ($resumen['por_categoria'] as $fila)
                    <li>
                        <div class="flex items-baseline justify-between gap-3 text-sm">
                            <span class="font-medium text-stone-900">{{ $fila['categoria']->etiqueta() }}</span>
                            <x-dinero :monto="$fila['monto']" class="text-xs text-stone-700" />
                        </div>
                        <div class="mt-1.5 h-2.5 overflow-hidden rounded bg-stone-100">
                            <span class="block h-full rounded-r" style="background:#f47230; width: {{ round((float) $fila['monto'] / max(0.01, (float) $maxCategoria) * 100, 1) }}%"></span>
                        </div>
                    </li>
                @empty
                    <li><x-estado-vacio icono="documento" titulo="Sin gastos registrados en este mes" /></li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.plataforma>
