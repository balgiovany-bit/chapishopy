<x-layouts.plataforma titulo="Tiendas">
    <x-encabezado-pagina antetitulo="Plataforma" titulo="Tiendas" descripcion="Todos los comercios registrados.">
        @can(App\Enums\RolPlataforma::TIENDAS)
            <x-slot:acciones>
                <x-boton :href="route('plataforma.tiendas.create')" icono="mas">Nueva tienda</x-boton>
            </x-slot:acciones>
        @endcan
    </x-encabezado-pagina>

    <form method="GET" action="{{ route('plataforma.tiendas.index') }}" class="mt-8 flex flex-col gap-3 sm:flex-row" role="search">
        <div class="relative flex-1">
            <x-icono nombre="lupa" clase="pointer-events-none absolute top-1/2 left-3.5 size-4.5 -translate-y-1/2 text-stone-400" />
            <label for="buscar" class="sr-only">Buscar por nombre o dirección</label>
            <input id="buscar" name="buscar" type="search" value="{{ $filtros['buscar'] ?? '' }}" maxlength="100" placeholder="Buscar por nombre o dirección…" class="entrada mt-0 pl-10">
        </div>
        <label for="estado" class="sr-only">Estado</label>
        <select id="estado" name="estado" class="entrada mt-0 sm:w-48">
            <option value="">Todos los estados</option>
            @foreach ($estados as $estado)
                <option value="{{ $estado->value }}" @selected(($filtros['estado'] ?? null) === $estado->value)>{{ $estado->etiqueta() }}</option>
            @endforeach
        </select>
        <x-boton variante="secundario">Filtrar</x-boton>
    </form>

    <section class="tarjeta mt-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead class="bg-stone-50/80">
                    <tr>
                        <th scope="col">Tienda</th>
                        <th scope="col">Dueño</th>
                        <th scope="col">Plan</th>
                        <th scope="col">Usuarios</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Alta</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($tiendas as $tienda)
                        <tr>
                            <td>
                                <a href="{{ route('plataforma.tiendas.show', $tienda) }}" class="group block">
                                    <span class="block font-medium text-stone-900 group-hover:text-marca-700">{{ $tienda->nombre }}</span>
                                    <span class="block text-xs text-stone-500">{{ $tienda->slug }}</span>
                                </a>
                            </td>
                            <td class="text-xs">
                                <span class="block text-stone-800">{{ $tienda->dueno?->nombre ?? '—' }}</span>
                                <span class="block text-stone-500">{{ $tienda->dueno?->email }}</span>
                            </td>
                            <td>
                                @if ($tienda->suscripcionVigente)
                                    <x-insignia :tono="$tienda->suscripcionVigente->estadoEfectivo()->tono()">{{ $tienda->suscripcionVigente->plan->nombre }}</x-insignia>
                                @else
                                    <span class="text-stone-400">—</span>
                                @endif
                            </td>
                            <td class="tabular-nums">{{ $tienda->usuarios_count }}</td>
                            <td><x-insignia :tono="$tienda->estado->tono()">{{ $tienda->estado->etiqueta() }}</x-insignia></td>
                            <td class="whitespace-nowrap"><x-fecha :valor="$tienda->created_at" formato="j M Y" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-estado-vacio icono="tienda" titulo="No hay tiendas con esos filtros" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $tiendas->links() }}
    </section>
</x-layouts.plataforma>
