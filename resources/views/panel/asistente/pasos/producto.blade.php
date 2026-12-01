<h1 class="text-2xl font-bold tracking-tight">Suba su primer producto</h1>
<p class="mt-2 text-stone-600">Con foto, precio y cuántas unidades tiene. Queda publicado al guardar. Los productos con tallas o colores se arman después en «Productos».</p>

@if ($productos->isNotEmpty())
    <div class="mt-6">
        <p class="etiqueta">Sus productos</p>
        <ul class="mt-2 flex flex-wrap gap-2">
            @foreach ($productos as $producto)
                <li class="inline-flex items-center gap-1.5 rounded-full bg-marca-50 px-3 py-1.5 text-sm font-medium text-marca-800 ring-1 ring-marca-200">
                    <x-icono nombre="check" clase="size-3.5" /> {{ $producto->nombre }}
                </li>
            @endforeach
        </ul>
    </div>
@endif

@if ($categorias->isEmpty())
    <div class="mt-6 rounded-lg bg-acento-50 px-4 py-3 text-sm text-stone-700 ring-1 ring-acento-200">
        Primero cree una categoría: cada producto va dentro de una.
        <a href="{{ route('panel.asistente.mostrar', 'categoria') }}" class="font-semibold underline">Crear una categoría</a>
    </div>
@else
    <form method="POST" action="{{ route('panel.asistente.producto') }}" enctype="multipart/form-data" class="mt-6 space-y-5" data-envio-unico>
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <x-campo nombre="nombre" etiqueta="Nombre del producto" requerido maxlength="150" placeholder="Pastillas de freno delanteras" />
            <div>
                <label for="campo-categoria" class="etiqueta">Categoría</label>
                <select id="campo-categoria" name="categoria_id" class="entrada" required>
                    @foreach ($categorias as $categoria)
                        <option value="{{ $categoria->id }}" @selected((string) old('categoria_id') === (string) $categoria->id)>{{ $categoria->parent_id ? '— ' : '' }}{{ $categoria->nombre }}</option>
                    @endforeach
                </select>
                @error('categoria_id')<p class="error-campo">{{ $message }}</p>@enderror
            </div>
            <x-campo nombre="precio" etiqueta="Precio (Q)" requerido inputmode="decimal" placeholder="150.00" />
            <x-campo nombre="stock" etiqueta="¿Cuántas unidades tiene?" requerido inputmode="numeric" placeholder="10" />
        </div>
        <x-campo nombre="descripcion_corta" etiqueta="Descripción corta" maxlength="300" placeholder="Lo que el comprador debe saber en una línea." />
        @include('panel.catalogo.productos.especificaciones', ['valores' => []])
        <div>
            <label for="campo-foto" class="etiqueta">Foto <span class="font-normal text-stone-400">(recomendada)</span></label>
            <input id="campo-foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="mt-1.5 block w-full text-sm file:mr-4 file:rounded-lg file:border-0 file:bg-stone-100 file:px-4 file:py-2 file:text-sm file:font-semibold">
            <p class="ayuda">Con buena luz y fondo liso. Después puede agregar más fotos y recortarlas.</p>
            @error('foto')<p class="error-campo">{{ $message }}</p>@enderror
        </div>
        <x-boton icono="check" data-texto-enviando="Publicando…">Guardar y publicar</x-boton>
    </form>
@endif

@if ($productos->isNotEmpty())
    <x-boton class="mt-8" icono="flecha-derecha" :href="route('panel.asistente.mostrar', 'entrega')">Listo, seguir con las entregas</x-boton>
@endif
