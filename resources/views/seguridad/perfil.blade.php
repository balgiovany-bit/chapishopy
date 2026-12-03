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

    {{-- Historial de inicios de sesión: solo los de esta cuenta, en esta área. --}}
    @php($otrasAbiertas = $sesionesAcceso->filter(fn ($s) => $s->id !== $sesionActual && $s->estaAbierta())->count())
    <section id="sesiones" class="tarjeta mt-6 scroll-mt-24 overflow-hidden">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-stone-100 p-6">
            <div>
                <h2 class="text-base font-semibold text-stone-900">Sesiones e inicios de sesión</h2>
                <p class="mt-1 text-sm text-stone-500">Dónde y cuándo entró a su cuenta. Si ve un dispositivo que no reconoce, ciérrelo y cambie su contraseña.</p>
            </div>
            @if ($otrasAbiertas > 0)
                <form method="POST" action="{{ route($area.'.perfil.sesiones.destroy-otras') }}" data-envio-unico
                    data-confirmar="¿Cerrar las demás sesiones?" data-confirmar-texto="En esos dispositivos tendrán que ingresar de nuevo. Esta sesión sigue abierta.">
                    @csrf
                    @method('DELETE')
                    <x-boton variante="secundario" icono="salir">Cerrar todas las demás ({{ $otrasAbiertas }})</x-boton>
                </form>
            @endif
        </div>

        <ul class="divide-y divide-stone-100">
            @forelse ($sesionesAcceso as $sesion)
                @php($esActual = $sesion->id === $sesionActual)
                @php($abierta = $sesion->estaAbierta())
                <li data-sesion="{{ $sesion->id }}" class="flex flex-wrap items-center gap-4 px-6 py-4 {{ $esActual ? 'bg-marca-50/40' : '' }}">
                    <span class="grid size-10 shrink-0 place-items-center rounded-full {{ $abierta ? 'bg-marca-50 text-marca-700' : 'bg-stone-100 text-stone-400' }}">
                        <x-icono :nombre="$sesion->esTelefono() ? 'movil' : 'escritorio'" clase="size-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-2 text-sm font-semibold text-stone-900">
                            {{ $sesion->dispositivo() }}
                            @if ($esActual)
                                <x-insignia tono="exito">Esta sesión</x-insignia>
                            @elseif ($abierta)
                                <x-insignia tono="info">Abierta</x-insignia>
                            @elseif ($sesion->motivo_cierre)
                                <x-insignia tono="neutro">{{ $sesion->motivo_cierre->etiqueta() }}</x-insignia>
                            @else
                                <x-insignia tono="neutro">Caducó por inactividad</x-insignia>
                            @endif
                        </p>
                        <p class="mt-0.5 text-xs text-stone-500">
                            IP {{ $sesion->ip ?? 'desconocida' }} · Entró el <x-fecha :valor="$sesion->iniciada_at" />
                            · Última actividad <x-fecha :valor="$sesion->ultima_actividad_at" relativa />
                        </p>
                    </div>
                    @if ($abierta && ! $esActual)
                        <form method="POST" action="{{ route($area.'.perfil.sesiones.destroy', $sesion->id) }}" data-envio-unico>
                            @csrf
                            @method('DELETE')
                            <x-boton variante="secundario" class="boton-chico">Cerrar</x-boton>
                        </form>
                    @endif
                </li>
            @empty
                <li class="px-6 py-8 text-center text-sm text-stone-500">Todavía no hay inicios de sesión registrados. Aparecen desde el próximo ingreso.</li>
            @endforelse
        </ul>
    </section>
</x-dynamic-component>
