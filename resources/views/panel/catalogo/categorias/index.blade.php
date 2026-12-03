<x-layouts.panel titulo="Categorías" modulo="catalogo">
    @php($dentroDe = (string) old('parent_id', (string) request()->integer('dentro_de') ?: ''))
    <x-encabezado-pagina antetitulo="Catálogo" titulo="Categorías"
        descripcion="Ordenan su vitrina y ayudan a sus compradores a encontrar lo que buscan." />

    <ol class="mt-6 grid gap-3 text-sm sm:grid-cols-3">
        @foreach (['Cree las categorías principales, por ejemplo «Ropa».', 'Dentro de cada una, agregue sus subcategorías con «+ Subcategoría», por ejemplo «Camisas».', 'Al crear un producto, elija la categoría más específica. La vitrina la muestra también dentro de la principal.'] as $paso => $texto)
            <li class="flex gap-3 rounded-xl bg-white p-4 ring-1 ring-stone-200">
                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-marca-50 text-xs font-bold text-marca-700">{{ $paso + 1 }}</span>
                <span class="text-stone-600">{{ $texto }}</span>
            </li>
        @endforeach
    </ol>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        <section class="tarjeta overflow-hidden">
            @forelse ($categorias as $categoria)
                <div class="border-b border-stone-100 last:border-b-0">
                    @include('panel.catalogo.categorias.fila', ['categoria' => $categoria, 'nivel' => 0])
                    @foreach ($categoria->hijas as $hija)
                        @include('panel.catalogo.categorias.fila', ['categoria' => $hija, 'nivel' => 1, 'heredaVitrina' => $categoria->solo_vitrina])
                    @endforeach
                </div>
            @empty
                <x-estado-vacio icono="etiqueta" titulo="Aún no hay categorías" descripcion="Cree la primera con el formulario de la derecha." />
            @endforelse
        </section>

        @can('create', App\Models\Categoria::class)
            <aside>
                <form method="POST" action="{{ route('panel.categorias.store') }}" id="nueva-categoria" class="tarjeta scroll-mt-20 space-y-5 p-6" data-envio-unico>
                    @csrf
                    <h2 class="text-sm font-semibold text-stone-900">{{ $dentroDe !== '' ? 'Nueva subcategoría' : 'Nueva categoría' }}</h2>
                    <x-campo nombre="nombre" id="nombre-categoria" etiqueta="Nombre" requerido maxlength="80" :autofocus="$dentroDe !== ''" />
                    <div>
                        <label for="campo-parent" class="etiqueta">Dentro de <span class="font-normal text-stone-400">(opcional)</span></label>
                        <select id="campo-parent" name="parent_id" class="entrada">
                            <option value="">Ninguna: categoría principal</option>
                            @foreach ($principales as $principal)
                                <option value="{{ $principal->id }}" @selected($dentroDe === (string) $principal->id)>{{ $principal->nombre }}</option>
                            @endforeach
                        </select>
                        @error('parent_id')<p class="error-campo">{{ $message }}</p>@enderror
                    </div>
                    <x-campo nombre="orden" etiqueta="Orden" tipo="number" min="0" max="9999" :valor="0" ayuda="Las menores aparecen primero." />
                    <input type="hidden" name="activa" value="1">
                    <label class="flex items-start gap-3 text-sm text-stone-700">
                        <input type="hidden" name="solo_vitrina" value="0">
                        <input type="checkbox" name="solo_vitrina" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked(old('solo_vitrina'))>
                        <span><span class="font-medium text-stone-900">Solo vitrina</span>: lo de esta categoría se compra solo en la tienda (armas, municiones).</span>
                    </label>
                    <x-boton class="w-full" icono="mas" data-texto-enviando="Creando…">Crear categoría</x-boton>
                </form>
            </aside>
        @endcan
    </div>
</x-layouts.panel>
