<x-layouts.panel titulo="Facturas">
    <x-encabezado-pagina antetitulo="Ventas" titulo="Facturas"
        descripcion="Los documentos fiscales que emitió su tienda, del más reciente al más antiguo." />

    <form method="GET" class="mt-8 flex flex-col gap-3 sm:flex-row" role="search">
        <label for="estado" class="sr-only">Estado</label>
        <select id="estado" name="estado" class="entrada mt-0 sm:w-56">
            <option value="">Todos los estados</option>
            @foreach (App\Enums\EstadoDocumentoFiscal::cases() as $estado)
                <option value="{{ $estado->value }}" @selected(($filtros['estado'] ?? null) === $estado->value)>{{ $estado->etiqueta() }}</option>
            @endforeach
        </select>
        <label for="tipo" class="sr-only">Tipo de documento</label>
        <select id="tipo" name="tipo" class="entrada mt-0 sm:w-72">
            <option value="">Todos los tipos</option>
            @foreach (App\Enums\TipoDte::cases() as $tipo)
                <option value="{{ $tipo->value }}" @selected(($filtros['tipo'] ?? null) === $tipo->value)>{{ $tipo->value }} · {{ $tipo->etiqueta() }}</option>
            @endforeach
        </select>
        <x-boton variante="secundario" icono="lupa">Filtrar</x-boton>
    </form>

    <section class="tarjeta mt-6 overflow-hidden">
        @if ($documentos->isEmpty())
            <x-estado-vacio icono="documento" titulo="Aún no hay facturas"
                descripcion="Cada pedido pagado emite su factura automáticamente y aparecerá aquí." />
        @else
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="bg-stone-50/80">
                        <tr>
                            <th scope="col">Documento</th>
                            <th scope="col">Receptor</th>
                            <th scope="col">Pedido</th>
                            <th scope="col">Estado</th>
                            <th scope="col" class="text-right">Total</th>
                            <th scope="col"><span class="sr-only">Descargas</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($documentos as $documento)
                            <tr>
                                <td>
                                    <p class="font-semibold text-stone-900">{{ $documento->tipo_dte->value }} {{ $documento->serieSat() ?? $documento->serie }}-{{ $documento->numeroSat() ?? $documento->numero }}</p>
                                    @if ($documento->uuid_autorizacion)<p class="font-mono text-[11px] text-stone-500">{{ $documento->uuid_autorizacion }}</p>@endif
                                    <p class="text-xs text-stone-500"><x-fecha :valor="$documento->fecha_certificacion ?? $documento->created_at" formato="j M Y, H:i" /></p>
                                </td>
                                <td>
                                    <p class="text-stone-900">{{ $documento->nombre_receptor }}</p>
                                    <p class="text-xs text-stone-500">NIT {{ $documento->nit_receptor }}</p>
                                </td>
                                <td><a href="{{ route('panel.pedidos.show', $documento->pedido_id) }}" class="font-medium text-stone-900 hover:text-marca-700">#{{ $documento->pedido?->numero }}</a></td>
                                <td><x-insignia :tono="$documento->estado->tono()">{{ $documento->estado->etiqueta() }}</x-insignia></td>
                                <td class="text-right"><x-dinero :monto="$documento->total" class="font-semibold text-stone-900" /></td>
                                <td class="whitespace-nowrap text-right">
                                    @if ($documento->certificado())
                                        <a href="{{ route('panel.documentos.pdf', $documento) }}" class="text-sm font-medium text-marca-700 hover:underline">PDF</a>
                                        <a href="{{ route('panel.documentos.xml', $documento) }}" class="ml-3 text-sm font-medium text-stone-600 hover:underline">XML</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $documentos->links() }}
        @endif
    </section>
</x-layouts.panel>
