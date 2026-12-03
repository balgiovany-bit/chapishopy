<x-dynamic-component :component="'layouts.'.$area" titulo="Seguridad">
    <x-encabezado-pagina antetitulo="Mi cuenta" titulo="Seguridad" descripcion="Contraseña y verificación en dos pasos de su cuenta." />

    @if ($usuario instanceof App\Models\User && $usuario->tieneContrasenaTemporal())
        <x-alerta tipo="aviso" class="mt-6">
            Entró con la contraseña temporal que le dio soporte. Escríbala como «contraseña actual» y elija una suya para seguir usando el panel.
        </x-alerta>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_1.2fr]">
        <section class="tarjeta p-6">
            <div class="flex items-start gap-4">
                <x-avatar :nombre="$usuario->nombre" tamano="size-12" />
                <div class="min-w-0">
                    <p class="truncate font-semibold text-stone-900">{{ $usuario->nombre }}</p>
                    <p class="truncate text-sm text-stone-500">{{ $usuario->email }}</p>
                </div>
            </div>

            <dl class="mt-6 space-y-4 border-t border-stone-100 pt-6 text-sm">
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-stone-500">Verificación en dos pasos</dt>
                    <dd>
                        @if ($usuario->tieneDosFactoresActivos())
                            <x-insignia tono="exito">Activa</x-insignia>
                        @else
                            <x-insignia tono="aviso">Inactiva</x-insignia>
                        @endif
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-stone-500">Último ingreso</dt>
                    <dd class="text-stone-800"><x-fecha :valor="$usuario->ultimo_acceso_at" /></dd>
                </div>
            </dl>

            <x-boton variante="secundario" :href="route($area.'.dos-factores.edit')" icono="escudo" class="mt-6 w-full">Administrar verificación en dos pasos</x-boton>
        </section>

        <section class="tarjeta p-6">
            <h2 class="text-base font-semibold text-stone-900">Cambiar contraseña</h2>
            <p class="mt-1 text-sm text-stone-500">Al cambiarla se cierran las demás sesiones abiertas de su cuenta.</p>

            <form method="POST" action="{{ route($area.'.perfil.contrasena') }}" class="mt-6 space-y-5" data-envio-unico>
                @csrf
                @method('PUT')
                <x-campo nombre="contrasena_actual" etiqueta="Contraseña actual" tipo="password" requerido autocomplete="current-password" />
                <x-campo nombre="password" etiqueta="Contraseña nueva" tipo="password" requerido autocomplete="new-password" ayuda="Al menos 10 caracteres, con mayúsculas, minúsculas y números." />
                <x-campo nombre="password_confirmation" etiqueta="Confirme la contraseña nueva" tipo="password" requerido autocomplete="new-password" />
                <div class="flex justify-end">
                    <x-boton data-texto-enviando="Guardando…">Actualizar contraseña</x-boton>
                </div>
            </form>
        </section>
    </div>
</x-dynamic-component>
