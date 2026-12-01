<x-layouts.panel titulo="Editar usuario">
    <a href="{{ route('panel.usuarios.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Usuarios
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$usuario->nombre" :descripcion="$usuario->email" />

    <form method="POST" action="{{ route('panel.usuarios.update', $usuario) }}" class="tarjeta mt-8 max-w-2xl" data-envio-unico>
        @csrf
        @method('PUT')
        <div class="space-y-5 p-6">
            <x-campo nombre="nombre" etiqueta="Nombre completo" :valor="$usuario->nombre" requerido />
            <div>
                <label for="campo-rol" class="etiqueta">Rol</label>
                <select id="campo-rol" name="rol" class="entrada" required>
                    @foreach ($roles as $rol)
                        <option value="{{ $rol->value }}" @selected(old('rol', $usuario->rol->value) === $rol->value)>{{ $rol->etiqueta() }}</option>
                    @endforeach
                </select>
                @error('rol')<p class="error-campo">{{ $message }}</p>@enderror
            </div>
            <fieldset>
                <legend class="etiqueta">Acceso al panel</legend>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    @foreach (['1' => ['Activo', 'Puede ingresar al panel.'], '0' => ['Inactivo', 'No puede ingresar; su historial se conserva.']] as $valor => [$texto, $detalle])
                        <label class="flex cursor-pointer gap-3 rounded-xl p-4 ring-1 ring-stone-200 transition has-checked:bg-marca-50 has-checked:ring-2 has-checked:ring-marca-600">
                            <input type="radio" name="activo" value="{{ $valor }}" class="mt-0.5 accent-marca-700"
                                @checked((string) old('activo', $usuario->activo ? '1' : '0') === $valor)>
                            <span>
                                <span class="block text-sm font-semibold text-stone-900">{{ $texto }}</span>
                                <span class="block text-xs text-stone-500">{{ $detalle }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('activo')<p class="error-campo">{{ $message }}</p>@enderror
            </fieldset>
        </div>
        <div class="flex justify-end gap-3 border-t border-stone-100 bg-stone-50/60 px-6 py-4">
            <x-boton variante="secundario" :href="route('panel.usuarios.index')">Cancelar</x-boton>
            <x-boton data-texto-enviando="Guardando…">Guardar cambios</x-boton>
        </div>
    </form>
</x-layouts.panel>
