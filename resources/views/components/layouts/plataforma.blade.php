@props(['titulo'])
@php
    $admin = auth('plataforma')->user();
    $menuLateral = request()->cookie('menu_lateral') === 'oculto' ? 'oculto' : 'visible';
@endphp
<x-layouts.base :titulo="$titulo" modulo="plataforma" class="bg-stone-100">
    <div class="lg:flex" data-menu-lateral="{{ $menuLateral }}">
        <div data-menu-fondo hidden class="fixed inset-0 z-30 bg-stone-950/50 backdrop-blur-sm lg:hidden"></div>

        <aside data-menu data-abierto="no"
            class="fixed top-(--alto-soporte) bottom-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-stone-950 transition-transform duration-200 lg:sticky lg:top-(--alto-soporte) lg:h-[calc(100dvh-var(--alto-soporte))] lg:translate-x-0">
            <div class="tejido pointer-events-none absolute inset-0 opacity-50" aria-hidden="true"></div>
            <div class="relative flex h-16 items-center justify-between px-5">
                <a href="{{ route('plataforma.inicio') }}">
                    <x-marca claro><x-slot:subtitulo>Plataforma</x-slot:subtitulo></x-marca>
                </a>
                <button type="button" data-menu-cerrar class="rounded-lg p-2 text-stone-400 hover:bg-white/5 hover:text-white lg:hidden" aria-label="Cerrar menú">
                    <x-icono nombre="cerrar" />
                </button>
                <button type="button" data-menu-ocultar class="hidden rounded-lg p-2 text-stone-400 hover:bg-white/5 hover:text-white lg:inline-flex" title="Ocultar menú" aria-label="Ocultar menú">
                    <x-icono nombre="chevron-izquierda" />
                </button>
            </div>

            <nav class="relative mt-4 flex-1 space-y-6 overflow-y-auto px-3 pb-6" aria-label="Menú de plataforma" data-menu-memoria="plataforma">
                <div class="space-y-1">
                    <x-enlace-nav oscuro :href="route('plataforma.inicio')" icono="tablero" :activo="request()->routeIs('plataforma.inicio')">Resumen</x-enlace-nav>
                    <x-enlace-nav oscuro :href="route('plataforma.tiendas.index')" icono="tienda" :activo="request()->routeIs('plataforma.tiendas.*')">Tiendas</x-enlace-nav>
                    <x-enlace-nav oscuro :href="route('plataforma.planes.index')" icono="capas" :activo="request()->routeIs('plataforma.planes.*')">Planes</x-enlace-nav>
                    <x-enlace-nav oscuro :href="route('plataforma.soporte.index')" icono="correo" :activo="request()->routeIs('plataforma.soporte.*')">Soporte y quejas</x-enlace-nav>
                    @can(App\Enums\RolPlataforma::FINANZAS)
                        <x-enlace-nav oscuro :href="route('plataforma.estadisticas')" icono="grafica" :activo="request()->routeIs('plataforma.estadisticas')">Estadísticas</x-enlace-nav>
                        <x-enlace-nav oscuro :href="route('plataforma.finanzas.index')" icono="tarjeta" :activo="request()->routeIs('plataforma.finanzas.*')">Finanzas</x-enlace-nav>
                    @endcan
                </div>
                <div>
                    <p class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-stone-500 uppercase">Control</p>
                    <div class="space-y-1">
                        <x-enlace-nav oscuro :href="route('plataforma.impersonaciones.index')" icono="soporte" :activo="request()->routeIs('plataforma.impersonaciones.*')">Impersonaciones</x-enlace-nav>
                        <x-enlace-nav oscuro :href="route('plataforma.auditoria.index')" icono="bitacora" :activo="request()->routeIs('plataforma.auditoria.*')">Auditoría</x-enlace-nav>
                        @can(App\Enums\RolPlataforma::COMUNICADOS)
                            <x-enlace-nav oscuro :href="route('plataforma.comunicados.index')" icono="info" :activo="request()->routeIs('plataforma.comunicados.*')">Comunicados</x-enlace-nav>
                        @endcan
                        @can(App\Enums\RolPlataforma::EQUIPO)
                            <x-enlace-nav oscuro :href="route('plataforma.equipo.index')" icono="usuarios" :activo="request()->routeIs('plataforma.equipo.*')">Equipo</x-enlace-nav>
                        @endcan
                        <x-enlace-nav oscuro :href="route('plataforma.perfil.edit')" icono="escudo" :activo="request()->routeIs('plataforma.perfil.*', 'plataforma.dos-factores.*')">Seguridad</x-enlace-nav>
                    </div>
                </div>
            </nav>

            <div class="relative border-t border-white/10 p-3">
                <div class="flex items-center gap-3 px-2 py-2">
                    <x-avatar :nombre="$admin->nombre" oscuro />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-white">{{ $admin->nombre }}</p>
                        <p class="truncate text-xs text-stone-400">{{ $admin->rol?->etiqueta() }} · {{ $admin->email }}</p>
                    </div>
                    <span class="hidden lg:block"><x-campanita :href="route('plataforma.notificaciones.index')" :recientes="route('plataforma.notificaciones.recientes')" :leer-todas="route('plataforma.notificaciones.leer-todas')" abre="arriba" :pendientes="$notificacionesSinLeer ?? 0" oscuro /></span>
                    <form method="POST" action="{{ route('plataforma.salir') }}">
                        @csrf
                        <button type="submit" class="rounded-lg p-2 text-stone-400 hover:bg-white/5 hover:text-white" title="Cerrar sesión" aria-label="Cerrar sesión">
                            <x-icono nombre="salir" />
                        </button>
                    </form>
                </div>
            </div>
            <div class="franja-tejida relative h-1.5 shrink-0" aria-hidden="true"></div>
        </aside>

        <div class="min-w-0 flex-1">
            <header data-encabezado-movil class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-stone-200 bg-white/85 px-4 backdrop-blur sm:px-6 lg:hidden">
                <button type="button" data-menu-abrir class="boton-fantasma rounded-lg p-2" title="Mostrar menú" aria-label="Mostrar menú">
                    <x-icono nombre="menu" />
                </button>
                <span class="text-sm font-semibold">Plataforma</span>
                <x-campanita :href="route('plataforma.notificaciones.index')" :recientes="route('plataforma.notificaciones.recientes')" :leer-todas="route('plataforma.notificaciones.leer-todas')" :pendientes="$notificacionesSinLeer ?? 0" class="ml-auto" />
            </header>

            <main id="contenido" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-10 lg:py-10">
                <x-alertas-sesion class="mb-6" />
                {{ $slot }}
            </main>
        </div>
    </div>

    @if ($demostracion ?? null)
        <x-plataforma.boton-demostracion :tiendas="$demostracion" />
    @endif
</x-layouts.base>
