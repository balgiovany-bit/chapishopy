<x-layouts.panel titulo="Devoluciones">
    <x-encabezado-pagina antetitulo="Ventas" titulo="Devoluciones"
        descripcion="Lo que los compradores devolvieron. Se registran desde el pedido entregado." />

    <form method="GET" class="mt-8 flex flex-col gap-3 sm:flex-row" role="search">
        <label for="estado" class="sr-only">Estado</label>
        <select id="estado" name="estado" class="entrada mt-0 sm:w-64">
            <option value="">Todos los estados</option>
            @foreach (App\Enums\EstadoDevolucion::cases() as $opcion)
                <option value="{{ $opcion->value }}" @selected($estado === $opcion->value)>{{ $opcion->etiqueta() }}</option>
            @endforeach
        </select>
        <x-boton variante="secundario" icono="lupa">Filtrar</x-boton>
    </form>

    <section class="tarjeta mt-6 overflow-hidden">
        @if ($devoluciones->isEmpty())
            <x-estado-vacio icono="bolsa" titulo="No hay devoluciones"
                descripcion="Cuando registre la devolución de un pedido entregado, aparecerá aquí." />
        @else
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="bg-stone-50/80">
                        <tr>
                            <th scope="col">Devolución</th>
                            <th scope="col">Pedido</th>
                            <th scope="col">Motivo</th>
                            <th scope="col">Estado</th>
                            <th scope="col" class="text-right">Acreditado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($devoluciones as $devolucion)
                            <tr>
                                <td>
                                    <p class="font-semibold text-stone-900">#{{ $devolucion->numero }}</p>
                                    <p class="text-xs text-stone-500"><x-fecha :valor="$devolucion->created_at" relativa /> · {{ $devolucion->items->sum('cantidad') }} {{ $devolucion->items->sum('cantidad') === 1 ? 'unidad' : 'unidades' }}</p>
                                </td>
                                <td><a href="{{ route('panel.pedidos.show', $devolucion->pedido_id) }}" class="font-medium text-stone-900 hover:text-marca-700">#{{ $devolucion->pedido?->numero }}</a></td>
                                <td class="max-w-xs truncate text-stone-700">{{ $devolucion->motivo }}</td>
                                <td><x-insignia :tono="$devolucion->estado->tono()">{{ $devolucion->estado->etiqueta() }}</x-insignia></td>
                                <td class="text-right"><x-dinero :monto="$devolucion->total()" class="font-semibold text-stone-900" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $devoluciones->links() }}
        @endif
    </section>
</x-layouts.panel>
