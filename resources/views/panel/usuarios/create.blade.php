<x-layouts.panel titulo="Invitar usuario">
    <a href="{{ route('panel.usuarios.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Usuarios
    </a>
    <x-encabezado-pagina class="mt-3" titulo="Invitar usuario"
        descripcion="Le enviaremos un correo para que defina su propia contraseña. Usted nunca la conocerá." />

    <form method="POST" action="{{ route('panel.usuarios.store') }}" class="tarjeta mt-8 max-w-2xl" data-envio-unico>
        @csrf
        <div class="space-y-5 p-6">
            <x-campo nombre="nombre" etiqueta="Nombre completo" requerido autocomplete="off" autofocus />
            <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" requerido autocomplete="off" ayuda="Con este correo ingresará al panel." />
            <div>
                <label for="campo-rol" class="etiqueta">Rol</label>
                <select id="campo-rol" name="rol" class="entrada" required>
                    @foreach ($roles as $rol)
                        <option value="{{ $rol->value }}" @selected(old('rol') === $rol->value)>{{ $rol->etiqueta() }}</option>
                    @endforeach
                </select>
                @error('rol')<p class="error-campo">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="flex justify-end gap-3 border-t border-stone-100 bg-stone-50/60 px-6 py-4">
            <x-boton variante="secundario" :href="route('panel.usuarios.index')">Cancelar</x-boton>
            <x-boton icono="correo" data-texto-enviando="Enviando…">Enviar invitación</x-boton>
        </div>
    </form>
</x-layouts.panel>
