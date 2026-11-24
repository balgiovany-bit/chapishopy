<x-layouts.panel titulo="Usuarios">
    <x-encabezado-pagina antetitulo="Administración" titulo="Usuarios"
        descripcion="Las personas que pueden entrar al panel de su tienda.">
        <x-slot:acciones>
            @if ($limite !== null)
                <span class="text-sm text-stone-500">{{ $empleadosActivos }} de {{ $limite }} empleados activos</span>
            @endif
            <x-boton :href="route('panel.usuarios.create')" icono="mas">Invitar usuario</x-boton>
        </x-slot:acciones>
    </x-encabezado-pagina>

    <section class="tarjeta mt-8 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead class="bg-stone-50/80">
                    <tr>
                        <th scope="col">Nombre</th>
                        <th scope="col">Rol</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Dos pasos</th>
                        <th scope="col">Último ingreso</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($usuarios as $usuario)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <x-avatar :nombre="$usuario->nombre" />
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-stone-900">{{ $usuario->nombre }}</p>
                                        <p class="truncate text-xs text-stone-500">{{ $usuario->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td><x-insignia :tono="$usuario->esDueno() ? 'oscuro' : 'neutro'" :punto="false">{{ $usuario->rol->etiqueta() }}</x-insignia></td>
                            <td>
                                @if (! $usuario->esDueno() && $usuario->invitacion_aceptada_at === null)
                                    <x-insignia tono="aviso">Invitación pendiente</x-insignia>
                                @elseif ($usuario->activo)
                                    <x-insignia tono="exito">Activo</x-insignia>
                                @else
                                    <x-insignia tono="neutro">Inactivo</x-insignia>
                                @endif
                            </td>
                            <td>
                                @if ($usuario->dos_factores_confirmado_at)
                                    <span class="inline-flex items-center gap-1 text-marca-700"><x-icono nombre="escudo" clase="size-4" /> Sí</span>
                                @else
                                    <span class="text-stone-400">No</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap"><x-fecha :valor="$usuario->ultimo_acceso_at" relativa /></td>
                            <td class="text-right">
                                @can('update', $usuario)
                                    <x-boton variante="fantasma" chico :href="route('panel.usuarios.edit', $usuario)">Editar</x-boton>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-estado-vacio icono="usuarios" titulo="Aún no hay usuarios" descripcion="Invite a su equipo para repartir el trabajo." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $usuarios->links() }}
    </section>
</x-layouts.panel>
