<x-layouts.panel titulo="Clientes">
    <x-encabezado-pagina antetitulo="Comercio" titulo="Clientes"
        descripcion="Quienes le han comprado, de quien más ha comprado a quien menos.">
        @if ($tiendaActiva && auth()->user()->can('exportar', $tiendaActiva))
            <x-slot:acciones>
                <x-boton variante="secundario" icono="descargar" :href="route('panel.exportar.clientes', array_filter(['buscar' => $buscar, 'promociones' => $promociones ? 1 : null]))">Exportar a Excel</x-boton>
            </x-slot:acciones>
        @endif
    </x-encabezado-pagina>

    <form method="GET" class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center" role="search">
        <label for="buscar" class="sr-only">Buscar</label>
        <input id="buscar" name="buscar" value="{{ $buscar }}" placeholder="Nombre o correo" class="entrada mt-0 sm:max-w-sm">
        <label class="inline-flex items-center gap-2 text-sm text-stone-700">
            <input type="checkbox" name="promociones" value="1" class="accent-marca-600" @checked($promociones)>
            Solo quienes aceptan promociones
        </label>
        <x-boton variante="secundario" icono="lupa">Buscar</x-boton>
    </form>
    <p class="mt-3 text-sm text-stone-600">
        <x-icono nombre="correo" clase="inline size-4 text-stone-400" />
        {{ $conPromociones }} {{ $conPromociones === 1 ? 'acepta' : 'aceptan' }} recibir promociones por correo y {{ $conPromociones === 1 ? 'confirmó' : 'confirmaron' }} su dirección.
        <a href="{{ route('panel.campanas.index') }}" class="font-medium text-marca-700 hover:underline">Escribirles una campaña</a>
    </p>

    <section class="tarjeta mt-6 overflow-hidden">
        @if ($clientes->isEmpty())
            <x-estado-vacio icono="usuario" :titulo="$buscar ? 'Ningún cliente coincide' : 'Aún no hay clientes'"
                descripcion="Cada comprador queda como cliente de su tienda con su primer pedido." />
        @else
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="bg-stone-50/80">
                        <tr>
                            <th scope="col">Cliente</th>
                            <th scope="col">Teléfono</th>
                            <th scope="col" class="text-right">Pedidos</th>
                            <th scope="col">Último pedido</th>
                            <th scope="col" class="text-right">Comprado</th>
                            <th scope="col">Promociones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($clientes as $cliente)
                            <tr>
                                <td>
                                    <a href="{{ route('panel.clientes.show', $cliente) }}" class="font-semibold text-stone-900 hover:text-marca-700">{{ $cliente->nombre }}</a>
                                    <p class="text-xs text-stone-500">{{ $cliente->email }}</p>
                                </td>
                                <td class="whitespace-nowrap text-stone-600">{{ $cliente->telefono ?? '—' }}</td>
                                <td class="text-right tabular-nums">{{ $cliente->pedidos_pagados }}<span class="text-stone-400"> / {{ $cliente->pedidos_count }}</span></td>
                                <td class="whitespace-nowrap text-stone-600">@if ($cliente->ultimo_pedido_at)<x-fecha :valor="$cliente->ultimo_pedido_at" relativa />@else — @endif</td>
                                <td class="text-right"><x-dinero :monto="$cliente->total_comprado ?? '0.00'" class="font-semibold text-stone-900" /></td>
                                <td class="whitespace-nowrap text-stone-600">
                                    @if (! $cliente->acepta_marketing)
                                        —
                                    @elseif ($cliente->email_verified_at === null)
                                        <span title="Las aceptó, pero aún no confirma su correo">Falta confirmar</span>
                                    @else
                                        <x-insignia tono="exito">Sí</x-insignia>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $clientes->links() }}
        @endif
    </section>
    <p class="mt-3 text-xs text-stone-500">"Pedidos" muestra los pagados sobre el total; "Comprado" suma solo los pedidos pagados.</p>
</x-layouts.panel>
