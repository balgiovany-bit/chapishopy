<x-layouts.plataforma :titulo="$miembro->nombre">
    @php($esUsted = $miembro->is(auth('plataforma')->user()))
    <a href="{{ route('plataforma.equipo.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Equipo
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$miembro->nombre" :descripcion="$miembro->email.($esUsted ? ' · es usted' : '')" />

    <div class="mt-8 grid max-w-5xl gap-6 lg:grid-cols-[1fr_20rem] lg:items-start">
        <form method="POST" action="{{ route('plataforma.equipo.update', $miembro) }}" class="tarjeta space-y-5 p-6" data-envio-unico>
            @csrf
            @method('PUT')
            <h2 class="text-sm font-semibold text-stone-900">Datos y rol</h2>
            <x-campo nombre="nombre" etiqueta="Nombre completo" requerido maxlength="120" :valor="$miembro->nombre" />
            @if ($esUsted)
                {{-- Nadie cambia su propio rol: se envía el actual y se muestra sin opciones. --}}
                <input type="hidden" name="rol" value="{{ $miembro->rol->value }}">
                <div>
                    <p class="etiqueta">Rol</p>
                    <p class="mt-1.5 text-sm font-semibold text-stone-900">{{ $miembro->rol->etiqueta() }}</p>
                    <p class="mt-1 text-xs text-stone-500">Su rol lo cambia otro superadministrador.</p>
                    @error('rol')<p class="error-campo">{{ $message }}</p>@enderror
                </div>
            @else
                @include('plataforma.equipo.campo-rol', ['actual' => old('rol', $miembro->rol->value)])
            @endif
            <div class="flex justify-end"><x-boton data-texto-enviando="Guardando…">Guardar cambios</x-boton></div>
        </form>

        <div class="space-y-6">
            <section class="tarjeta p-6">
                <h2 class="text-sm font-semibold text-stone-900">Acceso</h2>
                <p class="mt-1 text-xs text-stone-500">
                    {{ $miembro->activo ? 'Puede ingresar a la plataforma.' : 'No puede ingresar. Si tenía una sesión abierta, se cerró.' }}
                </p>
                @error('activo')<p class="error-campo">{{ $message }}</p>@enderror
                @unless ($esUsted && $miembro->activo)
                    <form method="POST" action="{{ route('plataforma.equipo.estado', $miembro) }}" class="mt-4" data-envio-unico>
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="activo" value="{{ $miembro->activo ? '0' : '1' }}">
                        <x-boton :variante="$miembro->activo ? 'peligro' : 'secundario'" class="w-full">{{ $miembro->activo ? 'Desactivar' : 'Reactivar' }}</x-boton>
                    </form>
                @endunless
            </section>

            <section class="tarjeta p-6">
                <h2 class="text-sm font-semibold text-stone-900">Contraseña temporal</h2>
                <p class="mt-1 text-xs text-stone-500">Si la olvidó o perdió su teléfono. Con la nueva contraseña deberá configurar otra vez su doble factor.</p>
                <form method="POST" action="{{ route('plataforma.equipo.contrasena', $miembro) }}" class="mt-4 space-y-4" data-envio-unico>
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="nueva-clave" class="etiqueta">Contraseña nueva</label>
                        <input id="nueva-clave" type="password" name="password" required autocomplete="new-password" class="entrada">
                        @error('password', 'contrasena')<p class="error-campo">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="nueva-clave-2" class="etiqueta">Repítala</label>
                        <input id="nueva-clave-2" type="password" name="password_confirmation" required autocomplete="new-password" class="entrada">
                    </div>
                    <x-boton variante="secundario" class="w-full" data-texto-enviando="Guardando…">Asignar contraseña</x-boton>
                </form>
            </section>
        </div>
    </div>
</x-layouts.plataforma>
