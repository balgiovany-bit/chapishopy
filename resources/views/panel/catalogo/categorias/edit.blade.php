<x-layouts.panel titulo="Editar categoría" modulo="catalogo">
    <a href="{{ route('panel.categorias.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Categorías
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$categoria->nombre" :descripcion="'/'.$categoria->slug" />

    <div class="mt-8 grid max-w-3xl gap-6">
        <form method="POST" action="{{ route('panel.categorias.update', $categoria) }}" enctype="multipart/form-data" class="tarjeta" data-envio-unico>
            @csrf
            @method('PUT')
            <div class="space-y-5 p-6">
                <x-campo nombre="nombre" etiqueta="Nombre" :valor="$categoria->nombre" requerido maxlength="80" />
                <details class="rounded-lg ring-1 ring-stone-200 [[open]]:pb-3" @if ($errors->has('slug')) open @endif>
                    <summary class="cursor-pointer px-3 py-2 text-xs font-medium text-stone-600">Opciones avanzadas: enlace de la categoría (/categoria/{{ $categoria->slug }})</summary>
                    <div class="px-3">
                        <x-campo nombre="slug" etiqueta="Enlace de la categoría" :valor="$categoria->slug" maxlength="80" ayuda="Se crea solo con el nombre. Cambiarlo rompe los enlaces que ya compartió." />
                    </div>
                </details>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="campo-parent" class="etiqueta">Dentro de</label>
                        <select id="campo-parent" name="parent_id" class="entrada">
                            <option value="">Ninguna: categoría principal</option>
                            @foreach ($principales as $principal)
                                <option value="{{ $principal->id }}" @selected((string) old('parent_id', $categoria->parent_id) === (string) $principal->id)>{{ $principal->nombre }}</option>
                            @endforeach
                        </select>
                        @error('parent_id')<p class="error-campo">{{ $message }}</p>@enderror
                    </div>
                    <x-campo nombre="orden" etiqueta="Orden" tipo="number" min="0" max="9999" :valor="$categoria->orden" />
                </div>
                <label class="flex items-center gap-3 text-sm text-stone-700">
                    <input type="hidden" name="activa" value="0">
                    <input type="checkbox" name="activa" value="1" class="size-4 rounded accent-marca-700" @checked(old('activa', $categoria->activa))>
                    Visible en la vitrina
                </label>
                <label class="flex items-start gap-3 rounded-xl bg-acento-50/60 p-4 text-sm text-stone-700 ring-1 ring-acento-200">
                    <input type="hidden" name="solo_vitrina" value="0">
                    <input type="checkbox" name="solo_vitrina" value="1" class="mt-0.5 size-4 rounded accent-marca-700" @checked(old('solo_vitrina', $categoria->solo_vitrina))>
                    <span><span class="font-semibold text-stone-900">Solo vitrina: todo lo de esta categoría se compra en la tienda.</span>
                        Para armas, municiones o lo que exige venta presencial. Sus productos, y los de sus subcategorías, se muestran con su precio y dónde conseguirlos, pero no se pueden comprar ni facturar en línea, aunque se olvide marcar alguno. Al desmarcarla, cada producto sigue en vitrina hasta que usted lo cambie.</span>
                </label>

                <div class="flex flex-col gap-4 rounded-xl bg-stone-50 p-4 ring-1 ring-stone-200 sm:flex-row sm:items-center">
                    <div class="size-20 shrink-0 overflow-hidden rounded-lg bg-white ring-1 ring-stone-200">
                        <x-imagen :public-id="$categoria->imagen_public_id" :ancho="200" :alt="$categoria->nombre" class="size-full" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <label for="campo-imagen" class="etiqueta">Imagen en la vitrina <span class="font-normal text-stone-400">(opcional)</span></label>
                        <input id="campo-imagen" type="file" name="imagen" accept="image/jpeg,image/png,image/webp"
                            class="mt-1.5 block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-stone-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-stone-700">
                        @error('imagen')
                            <p class="error-campo">{{ $message }}</p>
                        @else
                            <p class="ayuda">JPG, PNG o WebP de hasta 5 MB. Se muestra en la portada de su tienda.</p>
                        @enderror
                        @if ($categoria->imagen_public_id)
                            <label class="mt-2 flex items-center gap-2 text-xs text-stone-600">
                                <input type="checkbox" name="quitar_imagen" value="1" class="size-4 rounded accent-marca-700"> Quitar la imagen
                            </label>
                        @endif
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-3 border-t border-stone-100 bg-stone-50/60 px-6 py-4">
                <x-boton variante="secundario" :href="route('panel.categorias.index')">Cancelar</x-boton>
                <x-boton data-texto-enviando="Guardando…">Guardar</x-boton>
            </div>
        </form>

        @can('delete', $categoria)
            <form method="POST" action="{{ route('panel.categorias.destroy', $categoria) }}" class="tarjeta flex flex-col gap-4 p-6 sm:flex-row sm:items-center sm:justify-between"
                data-confirmar="¿Eliminar la categoría {{ $categoria->nombre }}? Sus productos quedarán sin categoría.">
                @csrf
                @method('DELETE')
                <div>
                    <p class="text-sm font-semibold text-stone-900">Eliminar categoría</p>
                    <p class="text-xs text-stone-500">Sus subcategorías pasan a ser principales y sus productos quedan sin categoría.</p>
                </div>
                <x-boton variante="peligro" chico>Eliminar</x-boton>
            </form>
        @endcan
    </div>
</x-layouts.panel>
