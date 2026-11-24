<x-layouts.plataforma titulo="Auditoría">
    <x-encabezado-pagina antetitulo="Control" titulo="Auditoría"
        descripcion="Bitácora de solo lectura. Nunca contiene contraseñas, tokens, firmas ni datos de tarjeta." />

    <form method="GET" action="{{ route('plataforma.auditoria.index') }}" class="mt-8 flex flex-col gap-3 sm:flex-row">
        <label for="evento" class="sr-only">Evento</label>
        <select id="evento" name="evento" class="entrada mt-0 sm:w-72">
            <option value="">Todos los eventos</option>
            @foreach ($eventos as $evento)
                <option value="{{ $evento->value }}" @selected(($filtros['evento'] ?? null) === $evento->value)>{{ $evento->etiqueta() }}</option>
            @endforeach
        </select>
        @if (! empty($filtros['tienda']))
            <input type="hidden" name="tienda" value="{{ $filtros['tienda'] }}">
        @endif
        <x-boton variante="secundario">Filtrar</x-boton>
        @if (! empty($filtros))
            <x-boton variante="fantasma" :href="route('plataforma.auditoria.index')">Limpiar</x-boton>
        @endif
    </form>

    <section class="tarjeta mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead class="bg-stone-50/80">
                    <tr>
                        <th scope="col">Fecha</th>
                        <th scope="col">Evento</th>
                        <th scope="col">Tienda</th>
                        <th scope="col">Quién</th>
                        <th scope="col">Detalle</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($registros as $registro)
                        <tr>
                            <td class="whitespace-nowrap text-xs"><x-fecha :valor="$registro->created_at" formato="j M Y, H:i:s" /></td>
                            <td><x-insignia :tono="$registro->evento->tono()">{{ $registro->evento->etiqueta() }}</x-insignia></td>
                            <td class="text-sm">
                                @if ($registro->tienda)
                                    <a href="{{ route('plataforma.auditoria.index', array_filter(['tienda' => $registro->tienda_id, 'evento' => $filtros['evento'] ?? null])) }}" class="hover:text-marca-700">{{ $registro->tienda->nombre }}</a>
                                @else
                                    <span class="text-stone-400">Plataforma</span>
                                @endif
                            </td>
                            <td class="text-xs">
                                <span class="block text-stone-800">{{ $registro->actor_tipo ? $registro->actor_tipo.' #'.($registro->actor_id ?? '—') : 'Anónimo' }}</span>
                                @if ($registro->administradorReal)
                                    <span class="mt-0.5 inline-flex items-center gap-1 text-acento-700"><x-icono nombre="soporte" clase="size-3.5" /> {{ $registro->administradorReal->nombre }}</span>
                                @endif
                                <span class="block text-stone-400">{{ $registro->ip }}</span>
                            </td>
                            <td class="max-w-xs">
                                @if ($registro->datos)
                                    <dl class="space-y-0.5 text-xs">
                                        @foreach ($registro->datos as $llave => $valor)
                                            <div class="flex gap-1.5">
                                                <dt class="text-stone-400">{{ $llave }}:</dt>
                                                <dd class="truncate text-stone-700" title="{{ is_array($valor) ? json_encode($valor, JSON_UNESCAPED_UNICODE) : $valor }}">{{ is_array($valor) ? json_encode($valor, JSON_UNESCAPED_UNICODE) : $valor }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-estado-vacio icono="bitacora" titulo="No hay registros con esos filtros" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $registros->links() }}
    </section>
</x-layouts.plataforma>
