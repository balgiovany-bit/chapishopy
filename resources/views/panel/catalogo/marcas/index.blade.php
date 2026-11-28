<x-layouts.panel titulo="Marcas" modulo="catalogo">
    <x-encabezado-pagina antetitulo="Catálogo" titulo="Marcas"
        descripcion="Las marcas de lo que vende. Se eligen en cada producto, y en su vitrina cada marca tiene su propia página." />

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        <section class="tarjeta overflow-hidden">
            @forelse ($marcas as $marca)
                <div class="flex items-center gap-3 border-b border-stone-100 px-5 py-3.5 last:border-b-0">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-stone-900">{{ $marca->nombre }}</p>
                        <p class="truncate text-xs text-stone-500">{{ $marca->productos_count }} {{ $marca->productos_count === 1 ? 'producto' : 'productos' }}</p>
                    </div>
                    @can('update', $marca)
                        <x-boton variante="fantasma" chico :href="route('panel.marcas.edit', $marca)">Editar</x-boton>
                    @endcan
                </div>
            @empty
                <x-estado-vacio icono="etiqueta" titulo="Aún no hay marcas" descripcion="Son opcionales. Si vende varias marcas, créelas aquí y elíjalas en cada producto." />
            @endforelse
        </section>

        @can('create', App\Models\Marca::class)
            <aside>
                <form method="POST" action="{{ route('panel.marcas.store') }}" class="tarjeta space-y-5 p-6" data-envio-unico>
                    @csrf
                    <h2 class="text-sm font-semibold text-stone-900">Nueva marca</h2>
                    <x-campo nombre="nombre" etiqueta="Nombre" requerido maxlength="80" placeholder="Por ejemplo, el nombre del fabricante" />
                    <x-boton class="w-full" icono="mas" data-texto-enviando="Creando…">Crear marca</x-boton>
                </form>
            </aside>
        @endcan
    </div>
</x-layouts.panel>
