<x-layouts.panel titulo="Páginas" modulo="contenido">
    <x-encabezado-pagina antetitulo="Vitrina" titulo="Páginas"
        descripcion="La página principal es la de inicio. Las secundarias cuentan quiénes son, muestran su galería o explican envíos y devoluciones; aparecen al pie y puede ponerlas en el menú.">
        <x-slot:acciones>
            <span class="text-sm text-stone-500">{{ $paginas->count() }} de {{ $maximo }}</span>
            @can('create', App\Models\Pagina::class)
                @if ($paginas->count() < $maximo)
                    <x-boton :href="route('panel.paginas.create')" icono="mas">Nueva página</x-boton>
                @endif
            @endcan
        </x-slot:acciones>
    </x-encabezado-pagina>

    <section class="tarjeta mt-8 flex flex-col gap-4 p-6 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-4">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-marca-50 text-marca-700"><x-icono nombre="inicio" clase="size-5" /></span>
            <div>
                <h2 class="text-sm font-semibold text-stone-900">Página principal</h2>
                <p class="mt-0.5 text-sm text-stone-500">La de inicio: lo primero que ven sus compradores. Se arma con secciones en el editor de la tienda.</p>
            </div>
        </div>
        @if ($tiendaActiva && auth()->user()->can('update', $tiendaActiva))
            <x-boton variante="secundario" icono="capas" :href="route('panel.editor.edit')">Abrir el editor</x-boton>
        @else
            <p class="text-xs text-stone-500">La edita el dueño de la tienda.</p>
        @endif
    </section>

    <h2 class="mt-10 text-sm font-semibold text-stone-900">Páginas secundarias</h2>

    <section class="tarjeta mt-3 overflow-hidden">
        @if ($paginas->isEmpty())
            <x-estado-vacio icono="documento" titulo="Aún no tiene páginas"
                descripcion="Una página de envíos y otra de cambios y devoluciones dan confianza a quien compra por primera vez.">
                @can('create', App\Models\Pagina::class)
                    <x-boton :href="route('panel.paginas.create')" icono="mas">Crear la primera</x-boton>
                @endcan
            </x-estado-vacio>
        @else
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="bg-stone-50/80">
                        <tr>
                            <th scope="col">Título</th>
                            <th scope="col">Estado</th>
                            <th scope="col">Orden</th>
                            <th scope="col">Actualizada</th>
                            <th scope="col"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($paginas as $pagina)
                            <tr>
                                <td>
                                    <p class="font-medium text-stone-900">{{ $pagina->titulo }}</p>
                                    <p class="text-xs text-stone-500">/paginas/{{ $pagina->slug }} · {{ $pagina->conSecciones() ? 'Con secciones' : 'Texto simple' }}</p>
                                </td>
                                <td>
                                    @if ($pagina->publicada)
                                        <x-insignia tono="exito">Publicada</x-insignia>
                                    @else
                                        <x-insignia tono="neutro">Borrador</x-insignia>
                                    @endif
                                </td>
                                <td class="tabular-nums">{{ $pagina->orden }}</td>
                                <td class="whitespace-nowrap"><x-fecha :valor="$pagina->updated_at" relativa /></td>
                                <td class="text-right whitespace-nowrap">
                                    @if ($pagina->publicada && ($tiendaActiva?->esPublica() ?? false))
                                        <x-boton variante="fantasma" chico :href="route('vitrina.pagina', ['tienda' => $tiendaActiva->slug, 'pagina' => $pagina->slug])" target="_blank" rel="noopener">Ver</x-boton>
                                    @endif
                                    @can('update', $pagina)
                                        @if ($pagina->conSecciones())
                                            <x-boton variante="fantasma" chico :href="route('panel.paginas.secciones.edit', $pagina)">Editar secciones</x-boton>
                                            <x-boton variante="fantasma" chico :href="route('panel.paginas.edit', $pagina)">Datos</x-boton>
                                        @else
                                            <x-boton variante="fantasma" chico :href="route('panel.paginas.edit', $pagina)">Editar</x-boton>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.panel>
