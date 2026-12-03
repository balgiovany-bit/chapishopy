<x-layouts.plataforma :titulo="$tienda->nombre">
    <a href="{{ route('plataforma.tiendas.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Tiendas
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$tienda->nombre" :descripcion="'/tienda/'.$tienda->slug">
        <x-slot:acciones>
            <x-insignia :tono="$tienda->estado->tono()" class="text-sm">{{ $tienda->estado->etiqueta() }}</x-insignia>
        </x-slot:acciones>
    </x-encabezado-pagina>

    @php($suscripcion = $tienda->suscripcionVigente)
    @php($estadoEfectivo = $suscripcion?->estadoEfectivo())

    <div class="mt-8 grid gap-6 xl:grid-cols-[1.6fr_1fr]">
        <div class="space-y-6">
            <section class="tarjeta p-6">
                <h2 class="text-sm font-semibold text-stone-900">Cuenta del comercio</h2>
                <dl class="mt-4 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-stone-500">Dueño</dt>
                        <dd class="mt-0.5 text-stone-900">{{ $tienda->dueno?->name ?? '—' }}</dd>
                        <dd class="text-xs text-stone-500">{{ $tienda->dueno?->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-500">Acceso del dueño</dt>
                        <dd class="mt-0.5 flex flex-wrap gap-1.5">
                            @if ($tienda->dueno?->invitacion_aceptada_at === null)
                                <x-insignia tono="aviso">Invitación pendiente</x-insignia>
                            @endif
                            @if ($tienda->dueno?->dos_factores_confirmado_at)
                                <x-insignia tono="exito">Doble factor</x-insignia>
                            @else
                                <x-insignia tono="peligro">Sin doble factor</x-insignia>
                            @endif
                        </dd>
                    </div>
                    <div><dt class="text-stone-500">Correo de contacto</dt><dd class="mt-0.5 text-stone-900">{{ $tienda->email ?? '—' }}</dd></div>
                    <div><dt class="text-stone-500">Teléfono</dt><dd class="mt-0.5 text-stone-900">{{ $tienda->telefono ?? '—' }}</dd></div>
                    <div><dt class="text-stone-500">NIT y régimen</dt><dd class="mt-0.5 text-stone-900">{{ $tienda->nit ?? 'Sin NIT' }} · {{ $tienda->regimen_fiscal->etiqueta() }}</dd></div>
                    <div><dt class="text-stone-500">Ubicación</dt><dd class="mt-0.5 text-stone-900">{{ collect([$tienda->municipio?->nombre, $tienda->departamento?->nombre])->filter()->implode(', ') ?: '—' }}</dd></div>
                    <div><dt class="text-stone-500">Empleados activos</dt><dd class="mt-0.5 text-stone-900 tabular-nums">{{ $empleadosActivos }}{{ $suscripcion?->plan?->limite_empleados !== null ? ' de '.$suscripcion->plan->limite_empleados : '' }}</dd></div>
                    <div><dt class="text-stone-500">Alta</dt><dd class="mt-0.5 text-stone-900"><x-fecha :valor="$tienda->created_at" /></dd></div>
                </dl>
                <p class="mt-6 border-t border-stone-100 pt-4 text-xs text-stone-500">Sin impersonar, la plataforma solo ve datos de la cuenta y agregados. Para revisar catálogo, pedidos o clientes, inicie una sesión de soporte.</p>
            </section>

            <section class="tarjeta overflow-hidden">
                <div class="flex items-center justify-between border-b border-stone-100 px-6 py-4">
                    <h2 class="text-sm font-semibold text-stone-900">Suscripción</h2>
                    @if ($estadoEfectivo)
                        <x-insignia :tono="$estadoEfectivo->tono()">{{ $estadoEfectivo->etiqueta() }}</x-insignia>
                    @endif
                </div>
                <ul class="divide-y divide-stone-100">
                    @forelse ($tienda->suscripciones as $historial)
                        <li class="flex flex-wrap items-center justify-between gap-2 px-6 py-3 text-sm">
                            <span class="font-medium text-stone-900">{{ $historial->plan->nombre }}</span>
                            <span class="text-stone-500">{{ $historial->estado->etiqueta() }}</span>
                            <span class="text-xs text-stone-500">
                                <x-fecha :valor="$historial->inicia_at" formato="j M Y" />
                                →
                                @if ($historial->termina_at)
                                    <x-fecha :valor="$historial->termina_at" formato="j M Y" />
                                @else
                                    sin fecha de fin
                                @endif
                            </span>
                            @if ($historial->motivo)
                                <span class="w-full text-xs text-stone-500">{{ $historial->motivo }}</span>
                            @endif
                        </li>
                    @empty
                        <li><x-estado-vacio icono="capas" titulo="Sin suscripción" /></li>
                    @endforelse
                </ul>
            </section>

            <section class="tarjeta overflow-hidden">
                <div class="flex items-center justify-between border-b border-stone-100 px-6 py-4">
                    <h2 class="text-sm font-semibold text-stone-900">Sesiones de soporte recientes</h2>
                    <a href="{{ route('plataforma.impersonaciones.index', ['tienda' => $tienda->id]) }}" class="text-sm font-semibold text-marca-700 hover:text-marca-800">Historial</a>
                </div>
                <ul class="divide-y divide-stone-100">
                    @forelse ($tienda->impersonaciones as $imp)
                        <li class="px-6 py-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-medium text-stone-900">{{ $imp->administrador->nombre }}</p>
                                <span class="text-xs text-stone-500"><x-fecha :valor="$imp->iniciada_at" /></span>
                            </div>
                            <p class="mt-1 text-sm text-stone-600">{{ $imp->motivo }}</p>
                            <p class="mt-1 text-xs text-stone-500">
                                @if ($imp->estaVigente())
                                    <x-insignia tono="aviso">En curso</x-insignia>
                                @else
                                    {{ $imp->motivo_fin?->etiqueta() ?? 'Caducó' }}
                                @endif
                            </p>
                        </li>
                    @empty
                        <li><x-estado-vacio icono="soporte" titulo="Sin sesiones de soporte" /></li>
                    @endforelse
                </ul>
            </section>
        </div>

        <aside class="space-y-6">
            @cannot(App\Enums\RolPlataforma::TIENDAS)
                <p class="rounded-xl bg-stone-50 px-4 py-3 text-xs text-stone-500 ring-1 ring-stone-200">
                    Su rol ({{ auth('plataforma')->user()->rol->etiqueta() }}) solo consulta esta ficha. Los cambios de plan y de estado los hace un superadministrador.
                </p>
            @endcannot
            @can(App\Enums\RolPlataforma::IMPERSONAR)
            <section class="tarjeta overflow-hidden ring-acento-200">
                <div class="bg-acento-50 px-6 py-4">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-acento-900"><x-icono nombre="soporte" clase="size-5" /> Entrar como soporte</h2>
                    <p class="mt-1 text-xs text-acento-800">Operará el panel como el dueño durante 30 minutos. Queda registrado con su nombre y el motivo, y la tienda verá la barra de soporte.</p>
                </div>
                <form method="POST" action="{{ route('plataforma.tiendas.impersonar', $tienda) }}" class="space-y-4 p-6" data-envio-unico>
                    @csrf
                    <div>
                        <div class="flex items-baseline justify-between">
                            <label for="motivo-impersonacion" class="etiqueta">Motivo</label>
                            <span class="text-xs text-stone-400 tabular-nums" data-contador="motivo-impersonacion"></span>
                        </div>
                        <textarea id="motivo-impersonacion" name="motivo" rows="3" maxlength="500" minlength="15" required
                            placeholder="Ej.: Ticket 482, el dueño no logra configurar sus datos fiscales."
                            class="entrada {{ $errors->impersonacion->has('motivo') ? 'entrada-error' : '' }}"></textarea>
                        @error('motivo', 'impersonacion')<p class="error-campo">{{ $message }}</p>@enderror
                    </div>
                    <x-boton variante="acento" class="w-full" icono="flecha-derecha" data-texto-enviando="Entrando…">Iniciar sesión de soporte</x-boton>
                </form>
            </section>
            @endcan

            @can(App\Enums\RolPlataforma::SOPORTE)
                @if ($tienda->dueno)
                    <section class="tarjeta p-6">
                        <h2 class="text-sm font-semibold text-stone-900">Doble factor del dueño</h2>
                        <p class="mt-1 text-xs leading-relaxed text-stone-500">
                            {{ $tienda->dueno->dos_factores_confirmado_at ? 'Activo.' : 'Sin configurar.' }}
                            Si perdió el teléfono, primero puede entrar con uno de sus <strong>códigos de recuperación</strong>.
                            Si también los perdió, verifique que es el dueño (llamada o videollamada, DPI) y reinícielo: al ingresar con su contraseña lo configurará de nuevo.
                        </p>
                        <form method="POST" action="{{ route('plataforma.tiendas.dos-factores', $tienda) }}" class="mt-4 space-y-3" data-confirmar="¿Reiniciar el doble factor de {{ $tienda->dueno->email }}?">
                            @csrf
                            <label for="motivo-dos-factores" class="etiqueta">Cómo verificó su identidad</label>
                            <textarea id="motivo-dos-factores" name="motivo" rows="2" maxlength="500" minlength="20" required class="entrada"
                                placeholder="Ej.: Ticket 77, videollamada con DPI a la vista."></textarea>
                            @error('motivo', 'dos_factores')<p class="error-campo">{{ $message }}</p>@enderror
                            <x-boton variante="secundario" class="w-full" icono="llave">Reiniciar doble factor</x-boton>
                        </form>
                    </section>
                @endif
            @endcan

            @can(App\Enums\RolPlataforma::TIENDAS)
                @php($erroresContrasena = $errors->getBag('contrasena'))
                <section class="tarjeta p-6">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-stone-900"><x-icono nombre="candado" clase="size-5 text-stone-500" /> Rescatar una cuenta</h2>
                    <p class="mt-1 text-xs leading-relaxed text-stone-500">
                        Solo si el usuario ya no puede recuperar su contraseña por correo. Verifique su identidad (videollamada, DPI) y póngale una
                        <strong>contraseña temporal</strong> que le dará por teléfono: al entrar deberá cambiarla y configurar de nuevo su doble factor. Le avisaremos por correo, sin la contraseña.
                    </p>
                    <ul class="mt-4 divide-y divide-stone-100 border-y border-stone-100">
                        @foreach ($tienda->usuarios as $usuario)
                            <li>
                                <details class="group py-3" @if ($erroresContrasena->any() && (int) old('usuario_id') === $usuario->id) open @endif>
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 text-sm">
                                        <span class="min-w-0">
                                            <span class="block truncate font-medium text-stone-900">{{ $usuario->name }}</span>
                                            <span class="block truncate text-xs text-stone-500">{{ $usuario->email }} · {{ $usuario->rol->etiqueta() }}{{ $usuario->activo ? '' : ' · inactivo' }}</span>
                                        </span>
                                        @if ($usuario->tieneContrasenaTemporal())
                                            <x-insignia tono="aviso">Temporal pendiente</x-insignia>
                                        @else
                                            <x-icono nombre="chevron-abajo" clase="size-4 shrink-0 text-stone-400 transition group-open:rotate-180" />
                                        @endif
                                    </summary>
                                    <form method="POST" action="{{ route('plataforma.tiendas.usuarios.contrasena', [$tienda, $usuario]) }}" class="mt-3 space-y-3"
                                        data-confirmar="¿Poner una contraseña temporal a {{ $usuario->email }}?" data-confirmar-texto="Se cerrarán sus sesiones abiertas y se reiniciará su doble factor." data-confirmar-tipo="peligro" data-confirmar-boton="Sí, restablecer">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="usuario_id" value="{{ $usuario->id }}">
                                        <div>
                                            <label for="motivo-contrasena-{{ $usuario->id }}" class="etiqueta">Cómo verificó su identidad</label>
                                            <textarea id="motivo-contrasena-{{ $usuario->id }}" name="motivo" rows="2" maxlength="500" minlength="20" required class="entrada"
                                                placeholder="Ej.: Ticket 91, perdió su correo; videollamada con DPI a la vista.">{{ (int) old('usuario_id') === $usuario->id ? old('motivo') : '' }}</textarea>
                                        </div>
                                        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2">
                                            <div>
                                                <label for="temporal-{{ $usuario->id }}" class="etiqueta">Contraseña temporal</label>
                                                <input id="temporal-{{ $usuario->id }}" type="password" name="password" minlength="12" required autocomplete="new-password" class="entrada">
                                            </div>
                                            <div>
                                                <label for="temporal-confirmacion-{{ $usuario->id }}" class="etiqueta">Confírmela</label>
                                                <input id="temporal-confirmacion-{{ $usuario->id }}" type="password" name="password_confirmation" minlength="12" required autocomplete="new-password" class="entrada">
                                            </div>
                                        </div>
                                        <p class="ayuda mt-0">Al menos 12 caracteres, con mayúsculas, minúsculas y números.</p>
                                        @if ((int) old('usuario_id') === $usuario->id)
                                            @foreach ($erroresContrasena->all() as $mensaje)
                                                <p class="error-campo">{{ $mensaje }}</p>
                                            @endforeach
                                        @endif
                                        <x-boton variante="secundario" class="w-full" icono="llave">Poner contraseña temporal</x-boton>
                                    </form>
                                </details>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endcan

            @can(App\Enums\RolPlataforma::TIENDAS)
            <section class="tarjeta p-6">
                <h2 class="text-sm font-semibold text-stone-900">Cambiar suscripción</h2>
                <p class="mt-1 text-xs text-stone-500">El cobro está simulado: el cambio de plan o de estado se hace aquí a mano y queda en el historial.</p>
                <form method="POST" action="{{ route('plataforma.tiendas.suscripcion', $tienda) }}" class="mt-4 space-y-4" data-confirmar="¿Aplicar el cambio de suscripción?">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-1 2xl:grid-cols-2">
                        <div>
                            <label for="suscripcion-plan" class="etiqueta">Plan</label>
                            <select id="suscripcion-plan" name="plan_id" class="entrada" required>
                                @foreach ($planes as $plan)
                                    <option value="{{ $plan->id }}" @selected((string) old('plan_id', $suscripcion?->plan_id) === (string) $plan->id)>{{ $plan->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="suscripcion-estado" class="etiqueta">Estado</label>
                            <select id="suscripcion-estado" name="estado" class="entrada" required>
                                @foreach ($estadosSuscripcion as $estado)
                                    <option value="{{ $estado->value }}" @selected(old('estado', $suscripcion?->estado->value) === $estado->value)>{{ $estado->etiqueta() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="suscripcion-motivo" class="etiqueta">Motivo</label>
                        <textarea id="suscripcion-motivo" name="motivo" rows="2" maxlength="500" required class="entrada" placeholder="Ej.: Pago de diciembre confirmado"></textarea>
                        @error('motivo', 'suscripcion')<p class="error-campo">{{ $message }}</p>@enderror
                    </div>
                    <x-boton variante="secundario" class="w-full" icono="capas">Aplicar</x-boton>
                </form>
            </section>

            <section class="tarjeta p-6">
                @php($suspendida = $tienda->estaSuspendida())
                <h2 class="text-sm font-semibold text-stone-900">{{ $suspendida ? 'Reactivar tienda' : ($tienda->esPublica() ? 'Suspender tienda' : 'Publicar o suspender') }}</h2>
                <p class="mt-1 text-xs text-stone-500">Suspendida: vitrina apagada y panel en solo lectura. Los pedidos y facturas se conservan.</p>
                <form method="POST" action="{{ route('plataforma.tiendas.estado', $tienda) }}" class="mt-4 space-y-4" data-confirmar="¿Cambiar el estado de {{ $tienda->nombre }}?">
                    @csrf
                    @method('PATCH')
                    <fieldset class="flex gap-3">
                        <legend class="sr-only">Nuevo estado</legend>
                        @foreach ([App\Enums\EstadoTienda::Activa, App\Enums\EstadoTienda::Suspendida] as $opcion)
                            <label class="flex flex-1 cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-sm ring-1 ring-stone-200 has-checked:bg-stone-50 has-checked:ring-2 has-checked:ring-stone-800">
                                <input type="radio" name="estado" value="{{ $opcion->value }}" class="accent-stone-800" @checked($tienda->estado !== $opcion && ($opcion === App\Enums\EstadoTienda::Activa ? ! $tienda->esPublica() : ! $suspendida))>
                                {{ $opcion === App\Enums\EstadoTienda::Activa ? 'Activa' : 'Suspendida' }}
                            </label>
                        @endforeach
                    </fieldset>
                    <div>
                        <label for="motivo-estado" class="etiqueta">Motivo</label>
                        <textarea id="motivo-estado" name="motivo" rows="2" maxlength="500" required class="entrada"></textarea>
                        @error('motivo', 'estado')<p class="error-campo">{{ $message }}</p>@enderror
                    </div>
                    <x-boton :variante="$suspendida ? 'primario' : 'peligro'" class="w-full" :icono="$suspendida ? 'reanudar' : 'pausa'">Cambiar estado</x-boton>
                </form>
            </section>
            @endcan
        </aside>
    </div>
</x-layouts.plataforma>
