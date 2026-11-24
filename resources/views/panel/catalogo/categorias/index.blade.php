<x-layouts.panel titulo="Categorías" modulo="catalogo">
    <x-encabezado-pagina antetitulo="Catálogo" titulo="Categorías"
        descripcion="Ordenan su vitrina. Admiten un nivel de subcategoría: Ropa › Camisas." />

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        <section class="tarjeta overflow-hidden">
            @forelse ($categorias as $categoria)
                <div class="border-b border-stone-100 last:border-b-0">
                    @include('panel.catalogo.categorias.fila', ['categoria' => $categoria, 'nivel' => 0])
                    @foreach ($categoria->hijas as $hija)
                        @include('panel.catalogo.categorias.fila', ['categoria' => $hija, 'nivel' => 1])
                    @endforeach
                </div>
            @empty
                <x-estado-vacio icono="etiqueta" titulo="Aún no hay categorías" descripcion="Cree la primera con el formulario de la derecha." />
            @endforelse
        </section>

        @can('create', App\Models\Categoria::class)
            <aside>
                <form method="POST" action="{{ route('panel.categorias.store') }}" class="tarjeta space-y-5 p-6" data-envio-unico>
                    @csrf
                    <h2 class="text-sm font-semibold text-stone-900">Nueva categoría</h2>
                    <x-campo nombre="nombre" id="nombre-categoria" etiqueta="Nombre" requerido maxlength="80" />
                    <div>
                        <label for="campo-parent" class="etiqueta">Dentro de <span class="font-normal text-stone-400">(opcional)</span></label>
                        <select id="campo-parent" name="parent_id" class="entrada">
                            <option value="">Ninguna: categoría principal</option>
                            @foreach ($principales as $principal)
                                <option value="{{ $principal->id }}" @selected((string) old('parent_id') === (string) $principal->id)>{{ $principal->nombre }}</option>
                            @endforeach
                        </select>
                        @error('parent_id')<p class="error-campo">{{ $message }}</p>@enderror
                    </div>
                    <x-campo nombre="orden" etiqueta="Orden" tipo="number" min="0" max="9999" :valor="0" ayuda="Las menores aparecen primero." />
                    <input type="hidden" name="activa" value="1">
                    <x-boton class="w-full" icono="mas" data-texto-enviando="Creando…">Crear categoría</x-boton>
                </form>
            </aside>
        @endcan
    </div>
</x-layouts.panel>
