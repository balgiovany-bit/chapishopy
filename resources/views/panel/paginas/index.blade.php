<x-layouts.panel titulo="Páginas" modulo="contenido">
    <x-encabezado-pagina antetitulo="Vitrina" titulo="Páginas"
        descripcion="Información fija de su tienda: quiénes son, envíos, cambios y devoluciones. Aparecen al pie de su vitrina.">
        <x-slot:acciones>
            <span class="text-sm text-stone-500">{{ $paginas->count() }} de {{ $maximo }}</span>
            @can('create', App\Models\Pagina::class)
                @if ($paginas->count() < $maximo)
                    <x-boton :href="route('panel.paginas.create')" icono="mas">Nueva página</x-boton>
                @endif
            @endcan
        </x-slot:acciones>
    </x-encabezado-pagina>

    <section class="tarjeta mt-8 overflow-hidden">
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
                                    <p class="text-xs text-stone-500">/paginas/{{ $pagina->slug }}</p>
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
                                        <x-boton variante="fantasma" chico :href="route('panel.paginas.edit', $pagina)">Editar</x-boton>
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
