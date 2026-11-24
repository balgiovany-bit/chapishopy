<x-layouts.plataforma titulo="Impersonaciones">
    <x-encabezado-pagina antetitulo="Control" titulo="Impersonaciones"
        descripcion="Cada vez que alguien de la plataforma operó una tienda: quién, cuándo, por qué y cómo terminó." />

    <section class="tarjeta mt-8 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead class="bg-stone-50/80">
                    <tr>
                        <th scope="col">Inicio</th>
                        <th scope="col">Administrador</th>
                        <th scope="col">Tienda</th>
                        <th scope="col">Motivo</th>
                        <th scope="col">Resultado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($impersonaciones as $imp)
                        <tr>
                            <td class="whitespace-nowrap"><x-fecha :valor="$imp->iniciada_at" /></td>
                            <td>
                                <span class="block text-stone-900">{{ $imp->administrador->nombre }}</span>
                                <span class="block text-xs text-stone-500">{{ $imp->ip }}</span>
                            </td>
                            <td>
                                <a href="{{ route('plataforma.tiendas.show', $imp->tienda_id) }}" class="font-medium text-stone-900 hover:text-marca-700">{{ $imp->tienda->nombre }}</a>
                                <span class="block text-xs text-stone-500">como {{ $imp->usuario->nombre }}</span>
                            </td>
                            <td class="max-w-sm"><p class="line-clamp-2 text-stone-600" title="{{ $imp->motivo }}">{{ $imp->motivo }}</p></td>
                            <td class="whitespace-nowrap">
                                @if ($imp->estaVigente())
                                    <x-insignia tono="aviso">En curso</x-insignia>
                                @else
                                    <span class="block text-stone-800">{{ $imp->motivo_fin?->etiqueta() ?? 'Caducó' }}</span>
                                    @if ($imp->terminada_at)
                                        <span class="block text-xs text-stone-500">{{ (int) $imp->iniciada_at->diffInMinutes($imp->terminada_at) }} min</span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-estado-vacio icono="soporte" titulo="No hay sesiones de soporte registradas" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $impersonaciones->links() }}
    </section>
</x-layouts.plataforma>
