<x-layouts.plataforma titulo="Equipo">
    <x-encabezado-pagina antetitulo="Plataforma" titulo="Equipo"
        descripcion="Las personas que administran {{ config('app.name') }} y lo que cada una puede hacer. Nadie ve datos de una tienda sin entrar como soporte, con motivo.">
        <x-slot:acciones>
            <x-boton :href="route('plataforma.equipo.create')" icono="mas">Agregar a alguien</x-boton>
        </x-slot:acciones>
    </x-encabezado-pagina>

    <div class="mt-8 grid gap-3 sm:grid-cols-3">
        @foreach ($roles as $rol)
            <div class="tarjeta p-4">
                <p class="text-sm font-semibold text-stone-900">{{ $rol->etiqueta() }}</p>
                <p class="mt-1 text-xs leading-relaxed text-stone-500">{{ $rol->descripcion() }}</p>
            </div>
        @endforeach
    </div>

    <section class="tarjeta mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead class="bg-stone-50/80">
                    <tr>
                        <th scope="col">Persona</th>
                        <th scope="col">Rol</th>
                        <th scope="col">Doble factor</th>
                        <th scope="col">Último acceso</th>
                        <th scope="col">Estado</th>
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($miembros as $miembro)
                        <tr class="{{ $miembro->activo ? '' : 'opacity-60' }}">
                            <td>
                                <span class="block font-medium text-stone-900">{{ $miembro->nombre }}</span>
                                <span class="block text-xs text-stone-500">{{ $miembro->email }}</span>
                            </td>
                            <td><x-insignia :tono="$miembro->rol === App\Enums\RolPlataforma::Superadministrador ? 'oscuro' : 'neutro'">{{ $miembro->rol->etiqueta() }}</x-insignia></td>
                            <td class="text-xs">{{ $miembro->dos_factores_confirmado_at ? 'Activo' : 'Pendiente (primer ingreso)' }}</td>
                            <td class="text-xs whitespace-nowrap">
                                @if ($miembro->ultimo_acceso_at)<x-fecha :valor="$miembro->ultimo_acceso_at" formato="j M Y, H:i" />@else<span class="text-stone-400">Nunca</span>@endif
                            </td>
                            <td><x-insignia :tono="$miembro->activo ? 'exito' : 'neutro'">{{ $miembro->activo ? 'Activo' : 'Desactivado' }}</x-insignia></td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('plataforma.equipo.edit', $miembro) }}" class="text-sm font-medium text-marca-700 hover:underline">Editar</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.plataforma>
