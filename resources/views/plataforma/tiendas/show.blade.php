<x-layouts.plataforma :titulo="$tienda->nombre">
    <a href="{{ route('plataforma.tiendas.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Tiendas
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$tienda->nombre" :descripcion="$tienda->slug">
        <x-slot:acciones>
            <x-insignia :tono="$tienda->estado->tono()" class="text-sm">{{ $tienda->estado->etiqueta() }}</x-insignia>
        </x-slot:acciones>
    </x-encabezado-pagina>

    <div class="mt-8 grid gap-6 xl:grid-cols-[1.6fr_1fr]">
        <div class="space-y-6">
            <section class="tarjeta p-6">
                <h2 class="text-sm font-semibold text-stone-900">Datos generales</h2>
                <dl class="mt-4 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-stone-500">Correo de contacto</dt><dd class="mt-0.5 text-stone-900">{{ $tienda->correo_contacto ?? '—' }}</dd></div>
                    <div><dt class="text-stone-500">Teléfono</dt><dd class="mt-0.5 text-stone-900">{{ $tienda->telefono ?? '—' }}</dd></div>
                    <div><dt class="text-stone-500">Alta</dt><dd class="mt-0.5 text-stone-900"><x-fecha :valor="$tienda->created_at" /></dd></div>
                    <div>
                        <dt class="text-stone-500">Suscripción</dt>
                        <dd class="mt-0.5 flex items-center gap-2 text-stone-900">
                            @if ($s = $tienda->suscripcionVigente)
                                {{ $s->plan->nombre }}
                                <x-insignia :tono="$s->estadoEfectivo()->tono()">{{ $s->estadoEfectivo()->etiqueta() }}</x-insignia>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    @if ($tienda->suscripcionVigente?->vence_en)
                        <div><dt class="text-stone-500">Vence</dt><dd class="mt-0.5 text-stone-900"><x-fecha :valor="$tienda->suscripcionVigente->vence_en" formato="j M Y" /></dd></div>
                    @endif
                </dl>
            </section>

            <section class="tarjeta overflow-hidden">
                <div class="border-b border-stone-100 px-6 py-4">
                    <h2 class="text-sm font-semibold text-stone-900">Usuarios ({{ $tienda->usuarios->count() }})</h2>
                </div>
                <ul class="divide-y divide-stone-100">
                    @foreach ($tienda->usuarios as $usuario)
                        <li class="flex items-center gap-3 px-6 py-3">
                            <x-avatar :nombre="$usuario->nombre" tamano="size-8" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-stone-900">{{ $usuario->nombre }}</p>
                                <p class="truncate text-xs text-stone-500">{{ $usuario->email }}</p>
                            </div>
                            <x-insignia :tono="$usuario->esDueno() ? 'oscuro' : 'neutro'" :punto="false">{{ $usuario->rol->etiqueta() }}</x-insignia>
                            @unless ($usuario->activo)<x-insignia tono="neutro">Inactivo</x-insignia>@endunless
                        </li>
                    @endforeach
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
                                <span class="text-xs text-stone-500"><x-fecha :valor="$imp->inicia_en" /></span>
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
                            placeholder="Ej.: Ticket 482, el dueño no logra configurar sus datos de contacto."
                            class="entrada {{ $errors->has('motivo') && ! old('estado') ? 'entrada-error' : '' }}">{{ old('estado') ? '' : old('motivo') }}</textarea>
                        @if (! old('estado'))
                            @error('motivo')<p class="error-campo">{{ $message }}</p>@enderror
                        @endif
                    </div>
                    <x-boton variante="acento" class="w-full" icono="flecha-derecha" data-texto-enviando="Entrando…">Iniciar sesión de soporte</x-boton>
                </form>
            </section>

            <section class="tarjeta p-6">
                @php($siguiente = $tienda->estaActiva() ? App\Enums\EstadoTienda::Suspendida : App\Enums\EstadoTienda::Activa)
                <h2 class="text-sm font-semibold text-stone-900">{{ $tienda->estaActiva() ? 'Suspender tienda' : 'Reactivar tienda' }}</h2>
                <p class="mt-1 text-xs text-stone-500">{{ $tienda->estaActiva() ? 'El panel queda bloqueado para el comercio. Los datos se conservan.' : 'El comercio vuelve a operar su panel.' }}</p>
                <form method="POST" action="{{ route('plataforma.tiendas.estado', $tienda) }}" class="mt-4 space-y-4"
                    data-confirmar="{{ $tienda->estaActiva() ? '¿Suspender '.$tienda->nombre.'?' : '¿Reactivar '.$tienda->nombre.'?' }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="estado" value="{{ $siguiente->value }}">
                    <div>
                        <label for="motivo-estado" class="etiqueta">Motivo</label>
                        <textarea id="motivo-estado" name="motivo" rows="2" maxlength="500" required class="entrada">{{ old('estado') ? old('motivo') : '' }}</textarea>
                        @if (old('estado'))
                            @error('motivo')<p class="error-campo">{{ $message }}</p>@enderror
                        @endif
                    </div>
                    <x-boton :variante="$tienda->estaActiva() ? 'peligro' : 'primario'" class="w-full" :icono="$tienda->estaActiva() ? 'pausa' : 'reanudar'">
                        {{ $tienda->estaActiva() ? 'Suspender' : 'Reactivar' }}
                    </x-boton>
                </form>
            </section>
        </aside>
    </div>
</x-layouts.plataforma>
