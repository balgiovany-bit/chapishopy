@props(['tienda', 'tema', 'categorias', 'unidades', 'menu', 'transparente' => false])
{{-- Encabezado de su color: logo, menú desplegable y buscador sobre el color principal. --}}
@php($hayMenu = ($menu['propio'] ? $menu['elementos'] !== [] : $categorias->isNotEmpty()) || ($menu['extras'] ?? []) !== [])
@php($fijo = $tema->personalizacion->encabezadoFijo($tema->plantilla))
<header data-encabezado="color" @if ($transparente) data-transparente @endif @class(['bg-tienda text-tienda-texto shadow-suave', 'sticky top-0 z-30' => $fijo, 'relative z-30' => ! $fijo])>
    <div class="mx-auto flex min-h-18 max-w-7xl items-center gap-3 px-5 py-2 sm:px-8">
        <x-vitrina.logo :tienda="$tienda" :tema="$tema" claro class="mr-auto lg:mr-6" />

        @if ($hayMenu)
            <nav class="hidden items-center gap-1 text-sm font-semibold lg:flex" aria-label="Menú" data-menu-estilo="{{ $menu['estilo'] }}">
                <x-vitrina.menu :menu="$menu" :categorias="$categorias" variante="moderna" :limite="$menu['propio'] ? null : 5" />
            </nav>
        @endif

        <x-vitrina.buscador claro class="ml-auto hidden w-64 md:block" />

        @if ($hayMenu)
            <x-vitrina.menu-movil :menu="$menu" :categorias="$categorias" claro class="lg:hidden" />
        @endif

        <x-vitrina.boton-menu :menu="$menu" />
        <x-vitrina.boton-cuenta claro />
        <x-vitrina.boton-carrito :unidades="$unidades" claro />
    </div>
    <div class="px-5 pb-3 md:hidden">
        <x-vitrina.buscador id="buscar-vitrina-movil" claro />
    </div>
</header>
@if ($transparente)
    {{-- Sin JavaScript se queda de su color. Con él, se vuelve transparente aquí mismo, antes de pintar,
         y deja su alto para que la portada suba debajo de él (vitrina.js lo actualiza). --}}
    <script nonce="{{ Vite::cspNonce() }}">(function(){var e=document.currentScript.previousElementSibling;e.setAttribute('data-transparente-activo','');document.documentElement.style.setProperty('--alto-encabezado',e.offsetHeight+'px');})();</script>
@endif
