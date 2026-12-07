<x-layouts.panel titulo="Soporte y quejas">
    <x-encabezado-pagina antetitulo="Ayuda" titulo="Soporte y quejas"
        descripcion="Pida ayuda al equipo de {{ config('app.name') }} y atienda las quejas y sugerencias que le dejan sus compradores.">
        @can('create', App\Models\SolicitudSoporte::class)
            <x-slot:acciones>
                <x-boton :href="route('panel.soporte.create')" icono="mas">Pedir ayuda</x-boton>
            </x-slot:acciones>
        @endcan
    </x-encabezado-pagina>

    {{-- Necesita JavaScript (borra lo visto en este navegador): recorrido.js lo muestra. --}}
    <section data-recorrido-reiniciar-tarjeta hidden class="tarjeta mt-8 flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-marca-50 text-marca-700"><x-icono nombre="pregunta" clase="size-5" /></span>
            <div>
                <h2 class="text-sm font-semibold text-stone-900">Guías de uso</h2>
                <p class="mt-0.5 text-sm text-stone-600">Las indicaciones que salieron la primera vez en el inicio, pedidos y productos. Vuelven a salir en cada pantalla la próxima vez que la abra.</p>
            </div>
        </div>
        <button type="button" data-recorrido-reiniciar class="boton boton-secundario shrink-0">
            <x-icono nombre="reanudar" clase="size-4.5 -ml-0.5" /> Volver a ver las guías
        </button>
    </section>

    <section class="tarjeta mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead class="bg-stone-50/80">
                    <tr>
                        <th scope="col">Asunto</th>
                        <th scope="col">De</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Última actividad</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($solicitudes as $solicitud)
                        <tr>
                            <td>
                                <a href="{{ route('panel.soporte.show', $solicitud) }}" class="group block">
                                    <span class="block font-medium text-stone-900 group-hover:text-marca-700">{{ $solicitud->asunto }}</span>
                                    <span class="block text-xs text-stone-500">#{{ $solicitud->id }}</span>
                                </a>
                            </td>
                            <td class="text-xs">
                                <span class="block text-stone-800">{{ $solicitud->origen === 'comprador' ? 'Comprador' : 'Su tienda' }}</span>
                                <span class="block text-stone-500">{{ $solicitud->nombre_contacto }}</span>
                            </td>
                            <td class="text-xs">{{ $solicitud->categoria->etiqueta() }}</td>
                            <td><x-insignia :tono="$solicitud->estado->tono()">{{ $solicitud->estado->etiqueta() }}</x-insignia></td>
                            <td class="text-xs whitespace-nowrap"><x-fecha :valor="$solicitud->ultima_actividad_at ?? $solicitud->created_at" formato="j M Y, H:i" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-estado-vacio icono="soporte" titulo="Sin solicitudes" descripcion="Cuando pida ayuda o un comprador deje una queja, aparecerá aquí." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $solicitudes->links() }}
    </section>
</x-layouts.panel>
