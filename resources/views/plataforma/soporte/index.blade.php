<x-layouts.plataforma titulo="Soporte y quejas">
    <x-encabezado-pagina antetitulo="Plataforma" titulo="Soporte y quejas"
        descripcion="Solicitudes de los comercios y quejas de los compradores, de todas las tiendas. Sin estado elegido se ocultan las cerradas." />

    <div class="mt-6 flex flex-wrap gap-2 text-sm">
        @php($base = request()->except(['asignada', 'page']))
        <a href="{{ route('plataforma.soporte.index', $base) }}" class="rounded-full px-3.5 py-1.5 font-medium ring-1 {{ ($filtros['asignada'] ?? null) === null ? 'bg-stone-900 text-white ring-stone-900' : 'bg-white text-stone-700 ring-stone-200 hover:ring-stone-300' }}">Todas</a>
        <a href="{{ route('plataforma.soporte.index', $base + ['asignada' => 'mias']) }}" class="rounded-full px-3.5 py-1.5 font-medium ring-1 {{ ($filtros['asignada'] ?? null) === 'mias' ? 'bg-stone-900 text-white ring-stone-900' : 'bg-white text-stone-700 ring-stone-200 hover:ring-stone-300' }}">Asignadas a mí</a>
        <a href="{{ route('plataforma.soporte.index', $base + ['asignada' => 'sin']) }}" class="rounded-full px-3.5 py-1.5 font-medium ring-1 {{ ($filtros['asignada'] ?? null) === 'sin' ? 'bg-stone-900 text-white ring-stone-900' : 'bg-white text-stone-700 ring-stone-200 hover:ring-stone-300' }}">
            Sin asignar @if ($sinAsignar > 0)<span class="ml-1 rounded-full bg-acento-400 px-1.5 text-xs font-bold text-stone-950">{{ $sinAsignar }}</span>@endif
        </a>
    </div>

    <form method="GET" action="{{ route('plataforma.soporte.index') }}" class="mt-4 grid gap-3 sm:grid-cols-[1fr_auto_auto_auto_auto]" role="search">
        @if ($filtros['asignada'] ?? null)<input type="hidden" name="asignada" value="{{ $filtros['asignada'] }}">@endif
        <div class="relative">
            <x-icono nombre="lupa" clase="pointer-events-none absolute top-1/2 left-3.5 size-4.5 -translate-y-1/2 text-stone-400" />
            <label for="buscar" class="sr-only">Buscar</label>
            <input id="buscar" name="buscar" type="search" value="{{ $filtros['buscar'] ?? '' }}" maxlength="100" placeholder="Asunto, correo o tienda…" class="entrada mt-0 pl-10">
        </div>
        <label for="estado" class="sr-only">Estado</label>
        <select id="estado" name="estado" class="entrada mt-0">
            <option value="">Pendientes y resueltas</option>
            <option value="todas" @selected(($filtros['estado'] ?? null) === 'todas')>Todas, también cerradas</option>
            @foreach ($estados as $estado)
                <option value="{{ $estado->value }}" @selected(($filtros['estado'] ?? null) === $estado->value)>{{ $estado->etiqueta() }}</option>
            @endforeach
        </select>
        <label for="categoria" class="sr-only">Categoría</label>
        <select id="categoria" name="categoria" class="entrada mt-0">
            <option value="">Todas las categorías</option>
            @foreach ($categorias as $categoria)
                <option value="{{ $categoria->value }}" @selected(($filtros['categoria'] ?? null) === $categoria->value)>{{ $categoria->etiqueta() }}</option>
            @endforeach
        </select>
        <label for="origen" class="sr-only">Origen</label>
        <select id="origen" name="origen" class="entrada mt-0">
            <option value="">Comercios y compradores</option>
            <option value="comercio" @selected(($filtros['origen'] ?? null) === 'comercio')>Solo comercios</option>
            <option value="comprador" @selected(($filtros['origen'] ?? null) === 'comprador')>Solo compradores</option>
        </select>
        <x-boton variante="secundario">Filtrar</x-boton>
    </form>

    <section class="tarjeta mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead class="bg-stone-50/80">
                    <tr>
                        <th scope="col">Asunto</th>
                        <th scope="col">Tienda</th>
                        <th scope="col">De</th>
                        <th scope="col">Prioridad</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Asignada</th>
                        <th scope="col">Actividad</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($solicitudes as $solicitud)
                        <tr>
                            <td>
                                <a href="{{ route('plataforma.soporte.show', $solicitud) }}" class="group block">
                                    <span class="block font-medium text-stone-900 group-hover:text-marca-700">{{ $solicitud->asunto }}</span>
                                    <span class="block text-xs text-stone-500">#{{ $solicitud->id }} · {{ $solicitud->categoria->etiqueta() }}</span>
                                </a>
                            </td>
                            <td class="text-xs">{{ $solicitud->tienda->nombre }}</td>
                            <td class="text-xs">
                                <span class="block text-stone-800">{{ $solicitud->origen === 'comprador' ? 'Comprador' : 'Comercio' }}</span>
                                <span class="block text-stone-500">{{ $solicitud->nombre_contacto }}</span>
                            </td>
                            <td><x-insignia :tono="$solicitud->prioridad->tono()" :punto="false">{{ $solicitud->prioridad->etiqueta() }}</x-insignia></td>
                            <td><x-insignia :tono="$solicitud->estado->tono()">{{ $solicitud->estado->etiqueta() }}</x-insignia></td>
                            <td class="text-xs">{{ $solicitud->asignado?->nombre ?? '—' }}</td>
                            <td class="text-xs whitespace-nowrap"><x-fecha :valor="$solicitud->ultima_actividad_at ?? $solicitud->created_at" formato="j M, H:i" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-estado-vacio icono="soporte" titulo="Nada pendiente con esos filtros" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $solicitudes->links() }}
    </section>
</x-layouts.plataforma>
