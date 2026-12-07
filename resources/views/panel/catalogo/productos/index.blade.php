<x-layouts.panel titulo="Productos" modulo="catalogo">
    <x-encabezado-pagina antetitulo="Catálogo" titulo="Productos" descripcion="Precio y stock viven en cada variante: talla, color o presentación.">
        <x-slot:acciones>
            @if ($plan?->limite_productos !== null)
                <span class="text-sm text-stone-500">{{ $totalProductos }} de {{ $plan->limite_productos }} productos</span>
            @endif
            @if ($tiendaActiva && auth()->user()->can('exportar', $tiendaActiva))
                <x-boton variante="secundario" icono="descargar" :href="route('panel.exportar.productos')">Exportar a Excel</x-boton>
            @endif
            @can('create', App\Models\Producto::class)
                <x-boton :href="route('panel.productos.create')" icono="mas" data-guia="1" data-guia-titulo="Nuevo producto"
                    data-guia-texto="Use «Nuevo producto» para crearlo con su nombre y su categoría. Se guarda sin publicar: nadie lo ve hasta que usted lo publique.">Nuevo producto</x-boton>
            @endcan
        </x-slot:acciones>
    </x-encabezado-pagina>

    <form method="GET" action="{{ route('panel.productos.index') }}" class="mt-8 flex flex-col gap-3 sm:flex-row" role="search"
        data-guia="2" data-guia-texto="Busque por nombre o filtre por categoría. «Sin publicar» le muestra los que todavía no ven sus compradores.">
        <div class="relative flex-1">
            <x-icono nombre="lupa" clase="pointer-events-none absolute top-1/2 left-3.5 size-4.5 -translate-y-1/2 text-stone-400" />
            <label for="buscar" class="sr-only">Buscar productos</label>
            <input id="buscar" name="buscar" type="search" value="{{ $filtros['buscar'] ?? '' }}" maxlength="100" placeholder="Buscar por nombre…" class="entrada mt-0 pl-10">
        </div>
        <label for="filtro-categoria" class="sr-only">Categoría</label>
        <select id="filtro-categoria" name="categoria" class="entrada mt-0 sm:w-56" data-enviar-al-cambiar>
            <option value="">Todas las categorías</option>
            @foreach ($categorias as $categoria)
                <option value="{{ $categoria->id }}" @selected((string) ($filtros['categoria'] ?? '') === (string) $categoria->id)>{{ $categoria->nombre }}</option>
                @foreach ($categoria->hijas as $hija)
                    <option value="{{ $hija->id }}" @selected((string) ($filtros['categoria'] ?? '') === (string) $hija->id)>— {{ $hija->nombre }}</option>
                @endforeach
            @endforeach
        </select>
        <label for="filtro-estado" class="sr-only">Estado</label>
        <select id="filtro-estado" name="estado" class="entrada mt-0 sm:w-40" data-enviar-al-cambiar>
            <option value="">Todos</option>
            <option value="publicado" @selected(($filtros['estado'] ?? '') === 'publicado')>Publicados</option>
            <option value="borrador" @selected(($filtros['estado'] ?? '') === 'borrador')>Sin publicar</option>
        </select>
        <x-boton variante="secundario">Filtrar</x-boton>
        @if ($hayFiltros)
            <x-boton variante="fantasma" :href="route('panel.productos.index')">Quitar filtros</x-boton>
        @endif
    </form>

    <section class="tarjeta mt-6 overflow-hidden" data-guia="3" data-guia-titulo="Su catálogo"
        data-guia-texto="El precio y el stock salen de las variantes de cada producto. Abra uno para cambiarlos, subir fotos o publicarlo.">
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead class="bg-stone-50/80">
                    <tr>
                        <th scope="col">Producto</th>
                        <th scope="col">Precio</th>
                        <th scope="col">Stock</th>
                        <th scope="col">Variantes</th>
                        <th scope="col">Estado</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($productos as $producto)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <x-imagen :public-id="$producto->imagenes->first()?->public_id" :ancho="96" class="size-11 shrink-0 rounded-lg ring-1 ring-stone-200" />
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-stone-900">{{ $producto->nombre }}</p>
                                        <p class="truncate text-xs text-stone-500">{{ $producto->categoria?->nombre ?? 'Sin categoría' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap">
                                @if ($producto->precio_minimo === null)
                                    <span class="text-stone-400">—</span>
                                @elseif ($producto->precio_minimo === $producto->precio_maximo)
                                    <x-dinero :monto="$producto->precio_minimo" />
                                @else
                                    <x-dinero :monto="$producto->precio_minimo" /> – <x-dinero :monto="$producto->precio_maximo" />
                                @endif
                            </td>
                            <td class="tabular-nums">
                                @php($stock = (int) $producto->stock_total)
                                <span class="{{ $stock === 0 ? 'font-medium text-red-600' : '' }}">{{ $stock }}</span>
                            </td>
                            <td class="tabular-nums">{{ $producto->variantes_count }}</td>
                            <td>
                                @if ($producto->activo)
                                    <x-insignia tono="exito">Publicado</x-insignia>
                                @else
                                    <x-insignia tono="neutro">Sin publicar</x-insignia>
                                @endif
                            </td>
                            <td class="text-right">
                                @can('update', $producto)
                                    <x-boton variante="fantasma" chico :href="route('panel.productos.edit', $producto)">Editar</x-boton>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                @if ($hayFiltros)
                                    <x-estado-vacio icono="lupa" titulo="Ningún producto coincide" descripcion="Pruebe con otra palabra, otra categoría o «Todos».">
                                        <x-boton variante="secundario" :href="route('panel.productos.index')">Quitar filtros</x-boton>
                                    </x-estado-vacio>
                                @else
                                <x-estado-vacio icono="cubo" titulo="No hay productos" descripcion="Cree su primer producto: con variantes si lo vende en tallas o colores.">
                                    @can('create', App\Models\Producto::class)
                                        <x-boton :href="route('panel.productos.create')" icono="mas">Nuevo producto</x-boton>
                                    @endcan
                                </x-estado-vacio>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $productos->links() }}
    </section>
</x-layouts.panel>
