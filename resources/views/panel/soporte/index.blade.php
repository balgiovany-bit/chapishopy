<x-layouts.panel titulo="Soporte y quejas">
    <x-encabezado-pagina antetitulo="Ayuda" titulo="Soporte y quejas"
        descripcion="Pida ayuda al equipo de {{ config('app.name') }} y atienda las quejas y sugerencias que le dejan sus compradores.">
        @can('create', App\Models\SolicitudSoporte::class)
            <x-slot:acciones>
                <x-boton :href="route('panel.soporte.create')" icono="mas">Pedir ayuda</x-boton>
            </x-slot:acciones>
        @endcan
    </x-encabezado-pagina>

    <section class="tarjeta mt-8 overflow-hidden">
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
