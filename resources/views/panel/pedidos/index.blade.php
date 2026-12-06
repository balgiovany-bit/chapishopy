<x-layouts.panel titulo="Pedidos">
    <x-encabezado-pagina antetitulo="Ventas" titulo="Pedidos"
        :descripcion="$pendientes > 0 ? $pendientes.' '.($pendientes === 1 ? 'pedido espera' : 'pedidos esperan').' confirmación de pago.' : 'Los pedidos de su tienda, del más reciente al más antiguo.'">
        <x-slot:acciones>
            @if ($tiendaActiva && auth()->user()->can('exportar', $tiendaActiva))
                <x-boton variante="secundario" icono="descargar" :href="route('panel.exportar.pedidos', array_filter($filtros))">Exportar a Excel</x-boton>
            @endif
            <x-boton variante="secundario" :href="route('panel.pedidos.hojas')" target="_blank" rel="noopener">Imprimir hojas por despachar</x-boton>
        </x-slot:acciones>
    </x-encabezado-pagina>

    <form method="GET" class="mt-8 flex flex-col gap-3 sm:flex-row" role="search">
        <label for="buscar" class="sr-only">Buscar</label>
        <input id="buscar" name="buscar" value="{{ $filtros['buscar'] ?? '' }}" placeholder="Número, nombre o correo del cliente" class="entrada mt-0 sm:max-w-sm">
        <label for="estado" class="sr-only">Estado</label>
        <select id="estado" name="estado" class="entrada mt-0 sm:w-56">
            <option value="">Todos los estados</option>
            @foreach ($estados as $estado)
                <option value="{{ $estado->value }}" @selected(($filtros['estado'] ?? null) === $estado->value)>{{ $estado->etiqueta() }}</option>
            @endforeach
        </select>
        <x-boton variante="secundario" icono="lupa">Filtrar</x-boton>
    </form>

    <section class="tarjeta mt-6 overflow-hidden">
        @if ($pedidos->isEmpty())
            <x-estado-vacio icono="documento" titulo="Aún no hay pedidos"
                descripcion="Cuando un comprador confirme su compra en la vitrina, aparecerá aquí." />
        @else
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="bg-stone-50/80">
                        <tr>
                            <th scope="col">Pedido</th>
                            <th scope="col">Cliente</th>
                            <th scope="col">Entrega</th>
                            <th scope="col">Estado</th>
                            <th scope="col" class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($pedidos as $pedido)
                            <tr>
                                <td>
                                    <a href="{{ route('panel.pedidos.show', $pedido) }}" class="font-semibold text-stone-900 hover:text-marca-700">#{{ $pedido->numero }}</a>
                                    <p class="text-xs text-stone-500"><x-fecha :valor="$pedido->created_at" relativa /> · {{ $pedido->items_count }} {{ $pedido->items_count === 1 ? 'producto' : 'productos' }}</p>
                                </td>
                                <td>
                                    <p class="text-stone-900">{{ $pedido->cliente?->nombre }}</p>
                                    <p class="text-xs text-stone-500">{{ $pedido->cliente?->email }}</p>
                                </td>
                                <td class="whitespace-nowrap">{{ $pedido->metodo_entrega->etiqueta() }}</td>
                                <td><x-insignia :tono="$pedido->estado->tono()">{{ $pedido->estado->etiqueta() }}</x-insignia></td>
                                <td class="text-right"><x-dinero :monto="$pedido->total" class="font-semibold text-stone-900" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $pedidos->links() }}
        @endif
    </section>
</x-layouts.panel>
