@props(['titulo', 'modulo' => 'panel', 'fuentes' => ['instrument-sans']])
@php
    $usuario = auth('web')->user();
    $tienda = $tiendaActiva ?? null;
    $soporte = $impersonacion ?? null;
@endphp
<x-layouts.base :titulo="$titulo" :modulo="$modulo" :fuentes="$fuentes" class="bg-stone-50">
    <x-slot:cabeza>{{ $cabeza ?? '' }}</x-slot:cabeza>
    @if ($soporte)
        {{-- Barra visible de impersonación: obligatoria mientras dure. --}}
        <div class="sticky top-0 z-40 bg-acento-400 text-stone-950">
            <div class="mx-auto flex max-w-screen-2xl flex-wrap items-center justify-between gap-x-6 gap-y-2 px-4 py-2.5 text-sm sm:px-6">
                <p class="flex items-center gap-2 font-medium">
                    <x-icono nombre="soporte" clase="size-5 shrink-0" />
                    <span><strong class="font-bold">Sesión de soporte</strong> · {{ $soporte->administrador->nombre }} está operando <strong class="font-bold">{{ $soporte->tienda->nombre }}</strong></span>
                </p>
                <div class="flex items-center gap-4">
                    <span class="inline-flex items-center gap-1.5 font-semibold tabular-nums">
                        <x-icono nombre="reloj" clase="size-4" />
                        Caduca en <span data-impersonacion-expira="{{ $soporte->expira_at->toIso8601String() }}">{{ max(0, (int) now()->diffInMinutes($soporte->expira_at)) }} min</span>
                    </span>
                    <form method="POST" action="{{ route('panel.impersonacion.finalizar') }}">
                        @csrf
                        <button type="submit" class="rounded-md bg-stone-950 px-3 py-1.5 text-xs font-semibold text-white hover:bg-stone-800">Finalizar soporte</button>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="lg:flex">
        {{-- Fondo del menú en móvil --}}
        <div data-menu-fondo hidden class="fixed inset-0 z-30 bg-stone-950/40 backdrop-blur-sm lg:hidden"></div>

        {{-- Menú lateral --}}
        <aside data-menu data-abierto="no"
            class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col border-r border-stone-200 bg-white transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
            <div class="flex h-16 items-center justify-between px-5">
                <a href="{{ route('panel.inicio') }}"><x-marca /></a>
                <button type="button" data-menu-cerrar class="boton-fantasma rounded-lg p-2 lg:hidden" aria-label="Cerrar menú">
                    <x-icono nombre="cerrar" />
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

            <nav class="flex-1 space-y-6 overflow-y-auto px-3 pb-6" aria-label="Menú principal">
                <div class="space-y-1">
                    <x-enlace-nav :href="route('panel.inicio')" icono="tablero" :activo="request()->routeIs('panel.inicio')">Inicio</x-enlace-nav>
                </div>

                <div>
                    <p class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-stone-400 uppercase">Comercio</p>
                    <div class="space-y-1">
                        <x-enlace-nav :href="route('panel.productos.index')" icono="cubo" :activo="request()->routeIs('panel.productos.*')">Productos</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.categorias.index')" icono="etiqueta" :activo="request()->routeIs('panel.categorias.*')">Categorías</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.marcas.index')" icono="destellos" :activo="request()->routeIs('panel.marcas.*')">Marcas</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.pedidos.index')" icono="bolsa" :activo="request()->routeIs('panel.pedidos.*')">Pedidos</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.documentos.index')" icono="documento" :activo="request()->routeIs('panel.documentos.*')">Facturas</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.devoluciones.index')" icono="reanudar" :activo="request()->routeIs('panel.devoluciones.*')">Devoluciones</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.envios.index')" icono="camion" :activo="request()->routeIs('panel.envios.*', 'panel.tarifas.*', 'panel.puntos-retiro.*')">Envíos</x-enlace-nav>
                        <x-enlace-nav :href="route('panel.cupones.index')" icono="etiqueta" :activo="request()->routeIs('panel.cupones.*')">Cupones</x-enlace-nav>
                        @if ($tienda)
                            @can('update', $tienda)
                                <x-enlace-nav :href="route('panel.pagos.edit')" icono="tarjeta" :activo="request()->routeIs('panel.pagos.*')">Cobros</x-enlace-nav>
                            @endcan
                        @endif
                        <x-enlace-nav :href="route('panel.clientes.index')" icono="usuario" :activo="request()->routeIs('panel.clientes.*')">Clientes</x-enlace-nav>
                    </div>
                </div>

                <div>
                    <p class="px-3 pb-2 text-[11px] font-semibold tracking-wider text-stone-400 uppercase">Vitrina</p>
                    <div class="space-y-1">
                        @if ($tienda)
                            @can('update', $tienda)
                                <x-enlace-nav :href="route('panel.apariencia.edit')" icono="pincel" :activo="request()->routeIs('panel.apariencia.*')">Apariencia</x-enlace-nav>
                            @endcan
                        @endif
                        <x-enlace-nav :href="route('panel.resenas.index')" icono="destellos" :activo="request()->routeIs('panel.resenas.*')">Reseñas</x-enlace-nav>
                        @can('viewAny', App\Models\Pagina::class)
                            <x-enlace-nav :href="route('panel.paginas.index')" icono="documento" :activo="request()->routeIs('panel.paginas.*')">Páginas</x-enlace-nav>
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
                            <x-enlace-nav :href="route('panel.usuarios.index')" icono="usuarios" :activo="request()->routeIs('panel.usuarios.*')">Usuarios</x-enlace-nav>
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
                <div class="flex items-center gap-3 rounded-lg px-2 py-2">
                    <x-avatar :nombre="$usuario->nombre" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-stone-900">{{ $usuario->nombre }}</p>
                        <p class="truncate text-xs text-stone-500">{{ $usuario->rol->etiqueta() }}</p>
                    </div>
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
            <header class="sticky {{ $soporte ? 'top-[52px] sm:top-[44px]' : 'top-0' }} z-20 flex h-16 items-center gap-3 border-b border-stone-200 bg-white/85 px-4 backdrop-blur sm:px-6 lg:hidden">
                <button type="button" data-menu-abrir class="boton-fantasma rounded-lg p-2" aria-label="Abrir menú">
                    <x-icono nombre="menu" />
                </button>
                <span class="truncate text-sm font-semibold">{{ $tienda?->nombre }}</span>
            </header>

            <main id="contenido" class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-10 lg:py-10">
                @if ($modoSoloLectura ?? false)
                    <x-alerta tipo="error" titulo="Panel en solo lectura" class="mb-6">
                        @if ($tienda?->estaSuspendida())
                            La plataforma suspendió esta tienda. Puede consultar y exportar su información, pero no hacer cambios. Comuníquese con soporte.
                        @else
                            La suscripción está {{ mb_strtolower($estadoSuscripcion?->etiqueta() ?? 'inactiva') }}. Puede consultar su información; para volver a operar, regularice el pago.
                        @endif
                    </x-alerta>
                @elseif (($estadoSuscripcion ?? null) === App\Enums\EstadoSuscripcion::Vencida)
                    <x-alerta tipo="aviso" titulo="Su suscripción venció" class="mb-6">
                        Está en periodo de gracia hasta el <x-fecha :valor="$tienda->suscripcionVigente->finDeGracia()" formato="j \d\e F" />. Después el panel quedará en solo lectura y la vitrina se apagará.
                    </x-alerta>
                @elseif ($tienda?->suscripcionVigente?->finVigencia()?->between(now(), now()->addDays(7)))
                    <x-alerta tipo="aviso" titulo="Su plan vence pronto" class="mb-6">
                        Su plan {{ $tienda->suscripcionVigente->plan->nombre }} vence el <x-fecha :valor="$tienda->suscripcionVigente->finVigencia()" formato="j \d\e F" />. Renuévelo para que su tienda siga vendiendo sin interrupción.
                    </x-alerta>
                @endif
                @foreach ($comunicadosPlataforma ?? [] as $comunicado)
                    <x-alerta :tipo="$comunicado['tono']->alerta()" :titulo="$comunicado['tono']->etiqueta().' de '.config('app.name').': '.$comunicado['titulo']" class="mb-4" descartable>
                        <span class="whitespace-pre-line">{{ $comunicado['cuerpo'] }}</span>
                    </x-alerta>
                @endforeach
                <x-alertas-sesion class="mb-6" />
                {{ $slot }}
            </main>
        </div>
    </div>
</x-layouts.base>
