@props(['titulo', 'modulo' => 'panel', 'fuentes' => ['instrument-sans']])
@php
    $usuario = auth('web')->user();
    $tienda = $tiendaActiva ?? null;
    $soporte = $impersonacion ?? null;
    $candado = fn (string $grupo) => ($bloqueosPanel ?? [])[$grupo] ?? null;
    $menuLateral = request()->cookie('menu_lateral') === 'oculto' ? 'oculto' : 'visible';
    $preferencias = App\Servicios\Panel\PreferenciasPanel::desde(request());
@endphp
<x-layouts.base :titulo="$titulo" :modulo="$modulo" :fuentes="$fuentes" :tema-panel="$preferencias['tema']" :letra-panel="$preferencias['letra']" class="bg-stone-50">
    <x-slot:cabeza>{{ $cabeza ?? '' }}</x-slot:cabeza>
    @if ($soporte)
        <x-barra-impersonacion :soporte="$soporte" />
    @endif

    <div class="lg:flex" data-menu-lateral="{{ $menuLateral }}">
        {{-- Fondo del menú en móvil --}}
        <div data-menu-fondo hidden class="fixed inset-0 z-30 bg-stone-950/40 backdrop-blur-sm lg:hidden"></div>

        {{-- Menú lateral: empieza debajo de la barra de soporte, si la hay --}}
        <aside data-menu data-abierto="no"
            class="fixed top-(--alto-soporte) bottom-0 left-0 z-40 flex w-72 -translate-x-full flex-col border-r border-stone-200 bg-white transition-transform duration-200 lg:sticky lg:top-(--alto-soporte) lg:h-[calc(100dvh-var(--alto-soporte))] lg:translate-x-0">
            <div class="flex h-16 items-center justify-between px-5">
                <a href="{{ route('panel.inicio') }}"><x-marca /></a>
                <button type="button" data-menu-cerrar class="boton-fantasma rounded-lg p-2 lg:hidden" aria-label="Cerrar menú">
                    <x-icono nombre="cerrar" />
                </button>
                <button type="button" data-menu-ocultar class="boton-fantasma hidden rounded-lg p-2 lg:inline-flex" title="Ocultar menú" aria-label="Ocultar menú">
                    <x-icono nombre="chevron-izquierda" />
                </button>
            </div>

            @if ($tienda)
                <div class="mx-4 mb-4 rounded-xl bg-stone-50 p-3 ring-1 ring-stone-200">
                    <p class="truncate text-sm font-semibold text-stone-900">{{ $tienda->nombre }}</p>
                    <p class="mt-0.5 truncate text-xs text-stone-500">{{ $tienda->slug }}</p>
                    @if ($tienda->suscripcionVigente)
                        <div class="mt-2.5 flex items-center justify-between">
                            <x-insignia :tono="$tienda->suscripcionVigente->estadoEfectivo()->tono()">{{ $tienda->suscripcionVigente->plan->nombre }}</x-insignia>
                            @if ($tienda->suscripcionVigente->termina_at)
                                <span class="text-[11px] text-stone-500">vence <x-fecha :valor="$tienda->suscripcionVigente->termina_at" formato="j M" /></span>
                            @endif
                        </div>
                    @endif
                </div>
            @endif

            <nav class="flex-1 space-y-6 overflow-y-auto px-3 pb-6" aria-label="Menú principal" data-menu-memoria="panel">
                <div class="space-y-1">
                    <x-enlace-nav :href="route('panel.inicio')" icono="tablero" :activo="request()->routeIs('panel.inicio')">Inicio</x-enlace-nav>
                    @if ($tienda)
                        @can('verEstadisticas', $tienda)
                            <x-enlace-nav :href="route('panel.estadisticas')" :bloqueado="$candado('ventas')" icono="grafica" :activo="request()->routeIs('panel.estadisticas')">Estadísticas</x-enlace-nav>
                        @endcan
                    @endif
                    @if (auth()->user()?->esDueno())
                        <x-enlace-nav :href="route('panel.asistente.mostrar')" icono="destellos" :activo="request()->routeIs('panel.asistente.*')">Recorrido de inicio</x-enlace-nav>
                    @endif
                </div>

                <div>
                    <p class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-stone-400 uppercase">Comercio</p>
                    <div class="space-y-1">
                        <x-enlace-nav :href="route('panel.categorias.index')" :bloqueado="$candado('categorias')" icono="etiqueta" :activo="request()->routeIs('panel.categorias.*')">Categorías</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.productos.index')" :bloqueado="$candado('catalogo')" icono="cubo" :activo="request()->routeIs('panel.productos.*')">Productos</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.marcas.index')" :bloqueado="$candado('catalogo')" icono="destellos" :activo="request()->routeIs('panel.marcas.*')">Marcas</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.campos.index')" :bloqueado="$candado('catalogo')" icono="documento" :activo="request()->routeIs('panel.campos.*')">Datos de productos</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.pedidos.index')" :bloqueado="$candado('ventas')" icono="bolsa" :activo="request()->routeIs('panel.pedidos.*')">Pedidos</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.documentos.index')" :bloqueado="$candado('ventas')" icono="documento" :activo="request()->routeIs('panel.documentos.*')">Facturas</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.devoluciones.index')" :bloqueado="$candado('ventas')" icono="reanudar" :activo="request()->routeIs('panel.devoluciones.*')">Devoluciones</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.envios.index')" :bloqueado="$candado('entregas')" icono="camion" :activo="request()->routeIs('panel.envios.*', 'panel.tarifas.*', 'panel.puntos-retiro.*')">Envíos</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.cupones.index')" :bloqueado="$candado('vitrina')" icono="etiqueta" :activo="request()->routeIs('panel.cupones.*')">Cupones</x-enlace-nav>
                        @if ($tienda)
                            @can('update', $tienda)
                                <x-enlace-nav :href="route('panel.pagos.edit')" :bloqueado="$candado('entregas')" icono="tarjeta" :activo="request()->routeIs('panel.pagos.*')">Cobros</x-enlace-nav>
                            @endcan
                        @endif
                        <x-enlace-nav :href="route('panel.clientes.index')" :bloqueado="$candado('ventas')" icono="usuario" :activo="request()->routeIs('panel.clientes.*')">Clientes</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.campanas.index')" :bloqueado="$candado('ventas')" icono="megafono" :activo="request()->routeIs('panel.campanas.*')">Campañas</x-enlace-nav>
                    </div>
                </div>

                <div>
                    <p class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-stone-400 uppercase">Vitrina</p>
                    <div class="space-y-1">
                        @if ($tienda)
                            @can('update', $tienda)
                                {{-- Secciones, estilo, logo, menú y pie: todo en un solo editor (03/12/2026). --}}
                                <x-enlace-nav :href="route('panel.editor.edit')" :bloqueado="$candado('vitrina')" icono="capas" :activo="request()->routeIs('panel.editor.*', 'panel.apariencia.*', 'panel.menu.*')">Editor de la tienda</x-enlace-nav>
                            @endcan
                        @endif
                        <x-enlace-nav :href="route('panel.resenas.index')" :bloqueado="$candado('ventas')" icono="destellos" :activo="request()->routeIs('panel.resenas.*')">Reseñas</x-enlace-nav>
                        @can('viewAny', App\Models\Pagina::class)
                            <x-enlace-nav :href="route('panel.paginas.index')" :bloqueado="$candado('vitrina')" icono="documento" :activo="request()->routeIs('panel.paginas.*')">Páginas</x-enlace-nav>
                        @endcan
                        @if ($tienda?->esPublica())
                            <x-enlace-nav :href="route('vitrina.portada', ['tienda' => $tienda->slug])" icono="flecha-externa" target="_blank" rel="noopener">Ver mi tienda</x-enlace-nav>
                        @endif
                    </div>
                </div>

                <div>
                    <p class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-stone-400 uppercase">Administración</p>
                    <div class="space-y-1">
                        @can('viewAny', App\Models\User::class)
                            <x-enlace-nav :href="route('panel.usuarios.index')" :bloqueado="$candado('vitrina')" icono="usuarios" :activo="request()->routeIs('panel.usuarios.*')">Usuarios</x-enlace-nav>
                        @endcan
                        @if ($tienda)
                            @can('update', $tienda)
                                <x-enlace-nav :href="route('panel.tienda.edit')" icono="tienda" :activo="request()->routeIs('panel.tienda.*')">Mi tienda</x-enlace-nav>
                            @endcan
                        @endif
                        @unless ($soporte)
                            <x-enlace-nav :href="route('panel.perfil.edit')" icono="escudo" :activo="request()->routeIs('panel.perfil.*', 'panel.dos-factores.*')">Seguridad</x-enlace-nav>
                        @endunless
                        @if ($tienda)
                            <x-enlace-nav :href="route('panel.soporte.index')" icono="soporte" :activo="request()->routeIs('panel.soporte.*')">Soporte y quejas</x-enlace-nav>
                        @endif
                    </div>
                </div>
            </nav>

            <div class="border-t border-stone-200 p-3">
                {{-- Preferencias de esta persona en este navegador: las guarda el JS en una cookie. --}}
                <div class="mb-1 grid grid-cols-2 gap-1.5 px-2 pt-1" role="group" aria-label="Cómo ve el panel">
                    <button type="button" data-preferencia-panel="tema" data-valor="oscuro" aria-pressed="{{ $preferencias['tema'] ? 'true' : 'false' }}"
                        class="flex items-center justify-center gap-1.5 rounded-lg px-2 py-1.5 text-xs font-medium text-stone-600 ring-1 ring-stone-200 transition hover:bg-stone-100 aria-pressed:bg-stone-900 aria-pressed:text-white aria-pressed:ring-stone-900">
                        <x-icono nombre="luna" clase="size-4" /> Modo oscuro
                    </button>
                    <button type="button" data-preferencia-panel="letra" data-valor="grande" aria-pressed="{{ $preferencias['letra'] ? 'true' : 'false' }}"
                        class="flex items-center justify-center gap-1.5 rounded-lg px-2 py-1.5 text-xs font-medium text-stone-600 ring-1 ring-stone-200 transition hover:bg-stone-100 aria-pressed:bg-stone-900 aria-pressed:text-white aria-pressed:ring-stone-900">
                        <span class="text-sm leading-none font-semibold" aria-hidden="true">Aa</span> Letra grande
                    </button>
                </div>
                <div class="flex items-center gap-3 rounded-lg px-2 py-2">
                    <x-avatar :nombre="$usuario->nombre" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-stone-900">{{ $usuario->nombre }}</p>
                        <p class="truncate text-xs text-stone-500">{{ $usuario->rol->etiqueta() }}</p>
                    </div>
                    <span class="hidden lg:block"><x-campanita :href="route('panel.notificaciones.index')" :recientes="route('panel.notificaciones.recientes')" :leer-todas="route('panel.notificaciones.leer-todas')" :soporte="(bool) $soporte" abre="arriba" :pendientes="$notificacionesSinLeer ?? 0" /></span>
                    @unless ($soporte)
                        <form method="POST" action="{{ route('panel.salir') }}">
                            @csrf
                            <button type="submit" class="boton-fantasma rounded-lg p-2" title="Cerrar sesión" aria-label="Cerrar sesión">
                                <x-icono nombre="salir" />
                            </button>
                        </form>
                    @endunless
                </div>
            </div>
        </aside>

        {{-- Contenido --}}
        <div class="min-w-0 flex-1">
            <header data-encabezado-movil class="sticky top-(--alto-soporte) z-20 flex h-16 items-center gap-3 border-b border-stone-200 bg-white/85 px-4 backdrop-blur sm:px-6 lg:hidden">
                <button type="button" data-menu-abrir class="boton-fantasma rounded-lg p-2" title="Mostrar menú" aria-label="Mostrar menú">
                    <x-icono nombre="menu" />
                </button>
                <span class="truncate text-sm font-semibold">{{ $tienda?->nombre }}</span>
                <x-campanita :href="route('panel.notificaciones.index')" :recientes="route('panel.notificaciones.recientes')" :leer-todas="route('panel.notificaciones.leer-todas')" :soporte="(bool) $soporte" :pendientes="$notificacionesSinLeer ?? 0" class="ml-auto" />
            </header>

            <main id="contenido" class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-10 lg:py-10" @if ($soporte) data-recorrido-apagado @endif>
                @if ($modoSoloLectura ?? false)
                    <x-alerta tipo="error" titulo="Panel en solo lectura" class="mb-6">
                        @if ($tienda?->estaSuspendida())
                            La plataforma suspendió esta tienda. Puede consultar y exportar su información, pero no hacer cambios. Comuníquese con soporte.
                        @else
                            La suscripción está {{ mb_strtolower($estadoSuscripcion?->etiqueta() ?? 'inactiva') }}. Puede consultar su información; para volver a operar, regularice el pago.
                        @endif
                        @can('create', App\Models\SolicitudSoporte::class)
                            <a href="{{ $tienda?->estaSuspendida() ? route('panel.soporte.create') : route('panel.soporte.create', ['tema' => 'renovar']) }}" class="mt-2 block font-semibold underline underline-offset-2">{{ $tienda?->estaSuspendida() ? 'Escribir a soporte' : 'Renovar mi plan' }}</a>
                        @endcan
                    </x-alerta>
                @elseif (($estadoSuscripcion ?? null) === App\Enums\EstadoSuscripcion::Vencida)
                    <x-alerta tipo="aviso" titulo="Su suscripción venció" class="mb-6">
                        Está en periodo de gracia hasta el <x-fecha :valor="$tienda->suscripcionVigente->finDeGracia()" formato="j \d\e F" />. Después el panel quedará en solo lectura y la vitrina se apagará.
                        @can('create', App\Models\SolicitudSoporte::class)
                            <a href="{{ route('panel.soporte.create', ['tema' => 'renovar']) }}" class="mt-2 block font-semibold underline underline-offset-2">Renovar mi plan</a>
                        @endcan
                    </x-alerta>
                @elseif ($tienda?->suscripcionVigente?->finVigencia()?->between(now(), now()->addDays(7)))
                    <x-alerta tipo="aviso" titulo="Su plan vence pronto" class="mb-6">
                        Su plan {{ $tienda->suscripcionVigente->plan->nombre }} vence el <x-fecha :valor="$tienda->suscripcionVigente->finVigencia()" formato="j \d\e F" />. Renuévelo para que su tienda siga vendiendo sin interrupción.
                        @can('create', App\Models\SolicitudSoporte::class)
                            <a href="{{ route('panel.soporte.create', ['tema' => 'renovar']) }}" class="mt-2 block font-semibold underline underline-offset-2">Renovar mi plan</a>
                        @endcan
                    </x-alerta>
                @endif
                @foreach ($comunicadosPlataforma ?? [] as $comunicado)
                    <x-alerta :tipo="$comunicado['tono']->alerta()" :titulo="$comunicado['tono']->etiqueta().' de '.config('app.name').': '.$comunicado['titulo']" class="mb-4" descartable>
                        <span class="whitespace-pre-line">{{ $comunicado['cuerpo'] }}</span>
                    </x-alerta>
                @endforeach
                <x-alertas-sesion class="mb-6" />
                @if (($bloqueosPanel ?? []) !== [] && ! request()->routeIs('panel.inicio'))
                    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-marca-50 px-4 py-3 text-sm ring-1 ring-marca-100" data-volver-lista>
                        <span class="text-marca-900">Está poniendo su tienda en marcha. Cuando termine aquí, vuelva a la lista para seguir con el siguiente paso.</span>
                        <a href="{{ route('panel.inicio') }}" class="boton boton-secundario boton-chico">← Volver a la lista</a>
                    </div>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.base>
