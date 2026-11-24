<x-layouts.panel titulo="Editar categoría" modulo="catalogo">
    <a href="{{ route('panel.categorias.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Categorías
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$categoria->nombre" :descripcion="'/'.$categoria->slug" />

    <div class="mt-8 grid max-w-3xl gap-6">
        <form method="POST" action="{{ route('panel.categorias.update', $categoria) }}" class="tarjeta" data-envio-unico>
            @csrf
            @method('PUT')
            <div class="space-y-5 p-6">
                <x-campo nombre="nombre" etiqueta="Nombre" :valor="$categoria->nombre" requerido maxlength="80" />
                <x-campo nombre="slug" etiqueta="Dirección" :valor="$categoria->slug" maxlength="80" ayuda="Minúsculas, números y guiones. Cambiarla rompe los enlaces que ya se compartieron." />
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
